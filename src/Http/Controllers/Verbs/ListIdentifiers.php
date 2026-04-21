<?php

namespace Ottosmops\OaiPmh\Http\Controllers\Verbs;

use Illuminate\Support\Facades\Config;

/**
 * ListIdentifiers verb (§4.3). Same filtering / pagination behaviour
 * as ListRecords but emits only the record headers — no metadata.
 * Uses `config('oai-pmh.limit_identifier')` for page size so servers
 * can return more headers per page than records.
 */
class ListIdentifiers extends ListRecords
{
    protected function viewName(): string
    {
        return 'oai-pmh::list-identifiers';
    }

    protected function limitForVerb(): int
    {
        return (int) Config::get('oai-pmh.limit_identifier', 200);
    }
}
