<?php

namespace Ottosmops\OaiPmh\DTOs;

use Illuminate\Support\Collection;

/**
 * Result of `OaiRepositoryContract::get()`.
 *
 * Carries the records for the current page plus the total list
 * cardinality so the package can emit `completeListSize` on the
 * resumption token per OAI-PMH §3.5 without making the repository
 * run the query twice.
 */
final class ListResult
{
    public function __construct(
        /** @var Collection<int, Record> */
        public readonly Collection $records,
        public readonly int $total,
    ) {}

    public static function empty(): self
    {
        return new self(collect(), 0);
    }

    public function isEmpty(): bool
    {
        return $this->records->isEmpty();
    }
}
