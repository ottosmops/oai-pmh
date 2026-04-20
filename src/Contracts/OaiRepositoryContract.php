<?php

namespace Ottosmops\OaiPmh\Contracts;

use Carbon\Carbon;
use Ottosmops\OaiPmh\DTOs\ListResult;
use Ottosmops\OaiPmh\DTOs\Record;

/**
 * Contract for supplying records to the OAI-PMH server.
 *
 * Implementations are registered per metadataPrefix in
 * `config('oai-pmh.metadataFormats.<prefix>.repository')`.
 *
 * The package handles protocol concerns (date parsing, resumption
 * tokens, error formatting, XML envelope) — implementors only fetch
 * records from their data source.
 */
interface OaiRepositoryContract
{
    /**
     * Paginated slice of records matching the filter, plus the total
     * result size so the package can emit `completeListSize` on the
     * resumption token.
     *
     * `$page` is zero-based. `$from`/`$until` are inclusive. `$set`
     * is an optional setSpec (may include colons for hierarchy per
     * §2.6); descendant-inclusion is the implementor's responsibility.
     */
    public function get(
        int $page,
        int $limit,
        ?Carbon $from = null,
        ?Carbon $until = null,
        ?string $set = null,
    ): ListResult;

    /**
     * Single record for a full OAI identifier (e.g. "oai:ns:local"),
     * or null if no such record exists.
     */
    public function getRecordForId(string $identifier): ?Record;

    /**
     * Earliest `updated_at` / modification datestamp across all
     * records in this repository, emitted as the
     * `<earliestDatestamp>` element of Identify responses.
     *
     * Returning null is allowed for empty repositories; the package
     * falls back to config('oai-pmh.earliestDatestamp') or epoch.
     */
    public function getEarliestDatestamp(): ?Carbon;
}
