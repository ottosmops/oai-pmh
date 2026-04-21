<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Illuminate\Contracts\Support\Responsable;
use Ottosmops\OaiPmh\Contracts\OaiRepositoryContract;
use Ottosmops\OaiPmh\DTOs\MetadataPrefix;
use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Exceptions\OaiException;
use Ottosmops\OaiPmh\Http\Responses\OaiResponse;

/**
 * ListMetadataFormats verb (§4.4). Returns every format advertised
 * via `config('oai-pmh.metadataFormats')`. If an `identifier` arg
 * is supplied, returns only the formats whose repository can
 * disseminate that identifier; if none can, emits `noMetadataFormats`.
 */
class ListMetadataFormats extends Verb
{
    public function handle(): Responsable
    {
        $identifier = isset($this->args['identifier']) && is_string($this->args['identifier'])
            ? $this->args['identifier']
            : null;

        $formats = MetadataPrefix::all();

        if ($identifier !== null && $identifier !== '') {
            $formats = array_values(array_filter($formats, function (MetadataPrefix $format) use ($identifier): bool {
                if ($format->repository === '' || ! class_exists($format->repository)) {
                    return false;
                }
                $repo = app($format->repository);
                if (! $repo instanceof OaiRepositoryContract) {
                    return false;
                }

                return $repo->getRecordForId($identifier) !== null;
            }));

            if (empty($formats)) {
                throw OaiException::of(Errors::idDoesNotExist);
            }
        }

        if (empty($formats)) {
            throw OaiException::of(Errors::noMetadataFormats);
        }

        return new OaiResponse('oai-pmh::list-metadata-formats', [
            'responseDate' => OaiResponse::now(),
            'requestAttributes' => $this->requestAttributes(),
            'baseUrl' => $this->baseUrl(),
            'formats' => $formats,
        ]);
    }
}
