<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Illuminate\Contracts\Support\Responsable;
use Ottosmops\OaiPmh\Contracts\OaiRepositoryContract;
use Ottosmops\OaiPmh\DTOs\MetadataPrefix;
use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Exceptions\OaiException;
use Ottosmops\OaiPmh\Http\Responses\OaiResponse;

/**
 * GetRecord verb (§4.1). Required args: identifier, metadataPrefix.
 * Errors: badArgument | cannotDisseminateFormat | idDoesNotExist.
 */
class GetRecord extends Verb
{
    public function handle(): Responsable
    {
        $this->assertRequired('identifier');
        $this->assertRequired('metadataPrefix');

        $identifier = (string) $this->args['identifier'];
        $prefix = (string) $this->args['metadataPrefix'];

        $format = MetadataPrefix::resolve($prefix);
        if ($format === null) {
            throw OaiException::of(Errors::cannotDisseminateFormat);
        }

        $repo = $this->resolveRepository($format);
        $record = $repo->getRecordForId($identifier);
        if ($record === null) {
            throw OaiException::of(Errors::idDoesNotExist);
        }

        return new OaiResponse('oai-pmh::get-record', [
            'responseDate' => OaiResponse::now(),
            'requestAttributes' => $this->requestAttributes(),
            'baseUrl' => $this->baseUrl(),
            'record' => $record,
            'metadataPrefix' => $format,
        ]);
    }

    private function resolveRepository(MetadataPrefix $format): OaiRepositoryContract
    {
        if ($format->repository === '' || ! class_exists($format->repository)) {
            throw OaiException::of(Errors::cannotDisseminateFormat, "No repository registered for '{$format->prefix}'");
        }
        $repo = app($format->repository);
        if (! $repo instanceof OaiRepositoryContract) {
            throw OaiException::of(Errors::cannotDisseminateFormat, "Repository for '{$format->prefix}' does not implement OaiRepositoryContract");
        }

        return $repo;
    }
}
