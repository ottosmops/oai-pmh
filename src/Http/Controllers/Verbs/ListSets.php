<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Config;
use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Exceptions\OaiException;
use Ottosmops\OaiPmh\Http\Responses\OaiResponse;

/**
 * ListSets verb (§4.6). Returns every set configured in
 * `config('oai-pmh.sets')`. Emits `noSetHierarchy` if the
 * config is empty — per OAI-PMH §3.6 that's the canonical way
 * to signal "this repository doesn't use sets".
 */
class ListSets extends Verb
{
    public function handle(): Responsable
    {
        $sets = (array) Config::get('oai-pmh.sets', []);

        if (empty($sets)) {
            throw OaiException::of(Errors::noSetHierarchy);
        }

        return new OaiResponse('oai-pmh::list-sets', [
            'responseDate' => OaiResponse::now(),
            'requestAttributes' => $this->requestAttributes(),
            'baseUrl' => $this->baseUrl(),
            'sets' => $sets,
        ]);
    }
}
