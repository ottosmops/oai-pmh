<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Config;
use Ottosmops\OaiPmh\Contracts\OaiRepositoryContract;
use Ottosmops\OaiPmh\DTOs\MetadataPrefix;
use Ottosmops\OaiPmh\Http\Responses\OaiResponse;

/**
 * Identify verb (§4.2). Returns repository metadata — name,
 * admin email, earliestDatestamp, deletedRecord mode, granularity,
 * plus optional oai-identifier sample and friends description.
 *
 * `earliestDatestamp` is sourced from the first registered
 * repository's `getEarliestDatestamp()`; if no repositories are
 * registered, falls back to `config('oai-pmh.earliestDatestamp')`
 * or epoch.
 */
class Identify extends Verb
{
    public function handle(): Responsable
    {
        $earliest = $this->resolveEarliestDatestamp();

        $sampleIdentifier = Config::get('oai-pmh.sample_identifier');
        if (is_callable($sampleIdentifier)) {
            $sampleIdentifier = $sampleIdentifier();
        }

        return new OaiResponse('oai-pmh::identify', [
            'responseDate' => OaiResponse::now(),
            'requestAttributes' => $this->requestAttributes(),
            'baseUrl' => $this->baseUrl(),
            'repositoryName' => Config::get('oai-pmh.repository_name', ''),
            'adminEmails' => array_filter((array) Config::get('oai-pmh.admin_email', [])),
            'earliestDatestamp' => $earliest,
            'deletedRecord' => Config::get('oai-pmh.deletedRecord', 'no'),
            'granularity' => Config::get('oai-pmh.granularity', 'YYYY-MM-DDThh:mm:ssZ'),
            'sampleIdentifier' => $sampleIdentifier,
            'friends' => Config::get('oai-pmh.friends', []),
        ]);
    }

    private function resolveEarliestDatestamp(): string
    {
        foreach (MetadataPrefix::all() as $format) {
            if ($format->repository !== '' && class_exists($format->repository)) {
                $repo = app($format->repository);
                if ($repo instanceof OaiRepositoryContract) {
                    $earliest = $repo->getEarliestDatestamp();
                    if ($earliest !== null) {
                        return $earliest->clone()->utc()->toIso8601ZuluString();
                    }
                }
            }
        }

        $fallback = Config::get('oai-pmh.earliestDatestamp');
        if ($fallback !== null) {
            return (string) $fallback;
        }

        return '1970-01-01T00:00:00Z';
    }
}
