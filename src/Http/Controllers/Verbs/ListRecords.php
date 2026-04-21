<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Carbon\Carbon;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Config;
use Ottosmops\OaiPmh\Contracts\OaiRepositoryContract;
use Ottosmops\OaiPmh\DTOs\MetadataPrefix;
use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Exceptions\OaiException;
use Ottosmops\OaiPmh\Http\Responses\OaiResponse;
use Ottosmops\OaiPmh\Services\DateGranularity;
use Ottosmops\OaiPmh\Services\ResumptionTokenCodec;
use Ottosmops\OaiPmh\Services\ResumptionTokenState;

/**
 * ListRecords verb (§4.5). Required: metadataPrefix (unless
 * resumptionToken). Optional: from, until, set.
 *
 * Emits full records with metadata payload. Uses
 * `config('oai-pmh.limit')` for page size; ListIdentifiers uses
 * its own `limit_identifier` config instead.
 */
class ListRecords extends Verb
{
    protected bool $identifiersOnly = false;

    public function handle(): Responsable
    {
        // When we were called via a resumptionToken, the controller
        // placed the decoded state in args under _tokenState.
        $tokenState = $this->args['_tokenState'] ?? null;
        $tokenState = $tokenState instanceof ResumptionTokenState ? $tokenState : null;

        if ($tokenState === null) {
            $this->assertRequired('metadataPrefix');
        }

        $prefix = (string) ($this->args['metadataPrefix'] ?? '');
        $format = MetadataPrefix::resolve($prefix);
        if ($format === null) {
            throw OaiException::of(Errors::cannotDisseminateFormat);
        }

        $repo = $this->resolveRepository($format);

        // Parse from/until with granularity checks (§2.7.1).
        [$from, $until] = $this->parseDates(
            isset($this->args['from']) && $this->args['from'] !== '' ? (string) $this->args['from'] : null,
            isset($this->args['until']) && $this->args['until'] !== '' ? (string) $this->args['until'] : null,
        );

        $set = isset($this->args['set']) && $this->args['set'] !== '' ? (string) $this->args['set'] : null;

        $limit = $tokenState !== null ? $tokenState->limit : $this->limitForVerb();
        $page = $tokenState !== null ? $tokenState->page : 0;

        $result = $repo->get(page: $page, limit: $limit, from: $from, until: $until, set: $set);

        if ($result->isEmpty()) {
            throw OaiException::of(Errors::noRecordsMatch);
        }

        $tokenText = '';
        $hasMore = ($page + 1) * $limit < $result->total;
        $cursor = $page * $limit;

        if ($hasMore) {
            $codec = app(ResumptionTokenCodec::class);
            $tokenText = $codec->encode(new ResumptionTokenState(
                metadataPrefix: $prefix,
                page: $page + 1,
                limit: $limit,
                from: isset($this->args['from']) ? (string) $this->args['from'] : ($tokenState?->from),
                until: isset($this->args['until']) ? (string) $this->args['until'] : ($tokenState?->until),
                set: $set,
            ));
        }

        // Final (closing) token is emitted even when empty per §3.5.
        $emitToken = $hasMore || $tokenState !== null;

        return new OaiResponse($this->viewName(), [
            'responseDate' => OaiResponse::now(),
            'requestAttributes' => $this->requestAttributes(),
            'baseUrl' => $this->baseUrl(),
            'records' => $result->records,
            'metadataPrefix' => $format,
            'token' => $tokenText,
            'emitToken' => $emitToken,
            'cursor' => $cursor,
            'completeListSize' => $result->total,
        ]);
    }

    protected function viewName(): string
    {
        return 'oai-pmh::list-records';
    }

    protected function limitForVerb(): int
    {
        return (int) Config::get('oai-pmh.limit', 50);
    }

    private function resolveRepository(MetadataPrefix $format): OaiRepositoryContract
    {
        if ($format->repository === '' || ! class_exists($format->repository)) {
            throw OaiException::of(Errors::cannotDisseminateFormat);
        }
        $repo = app($format->repository);
        if (! $repo instanceof OaiRepositoryContract) {
            throw OaiException::of(Errors::cannotDisseminateFormat);
        }

        return $repo;
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function parseDates(?string $from, ?string $until): array
    {
        if ($from !== null && DateGranularity::detect($from) === null) {
            throw OaiException::of(Errors::badArgument, "Argument 'from' is malformed; use YYYY-MM-DD or YYYY-MM-DDThh:mm:ssZ");
        }
        if ($until !== null && DateGranularity::detect($until) === null) {
            throw OaiException::of(Errors::badArgument, "Argument 'until' is malformed; use YYYY-MM-DD or YYYY-MM-DDThh:mm:ssZ");
        }
        if ($from !== null && $until !== null && ! DateGranularity::sameGranularity($from, $until)) {
            throw OaiException::of(Errors::badArgument, "Arguments 'from' and 'until' must share the same granularity");
        }

        $fromCarbon = $from !== null ? DateGranularity::parse($from, asFrom: true) : null;
        $untilCarbon = $until !== null ? DateGranularity::parse($until, asFrom: false) : null;

        if ($fromCarbon !== null && $untilCarbon !== null && $fromCarbon->gt($untilCarbon)) {
            throw OaiException::of(Errors::badArgument, "'from' must be less than or equal to 'until'");
        }

        return [$fromCarbon, $untilCarbon];
    }
}
