<?php

namespace Ottosmops\OaiPmh\Tests\Fixtures;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Ottosmops\OaiPmh\Contracts\OaiRepositoryContract;
use Ottosmops\OaiPmh\DTOs\Identifier;
use Ottosmops\OaiPmh\DTOs\ListResult;
use Ottosmops\OaiPmh\DTOs\Record;

/**
 * In-memory repository backed by a plain array of Records. Used
 * throughout the package test suite as a stand-in for a real data
 * source — lets us exercise every verb and error path without any
 * database, filesystem, or network calls.
 */
class InMemoryRepository implements OaiRepositoryContract
{
    /** @var Collection<int, Record> */
    private Collection $records;

    public function __construct(array $records = [])
    {
        $this->records = collect($records);
    }

    public static function withSampleData(int $count = 10, string $namespace = 'example.org'): self
    {
        $records = [];
        for ($i = 1; $i <= $count; $i++) {
            $records[] = new Record(
                identifier: new Identifier($namespace, "record-{$i}"),
                datestamp: Carbon::parse('2026-04-01T00:00:00Z')->addDays($i),
                sets: $i <= 5 ? ['fonds'] : ['series'],
                metadataXml: self::oaiDcFragment("Record {$i}"),
            );
        }

        return new self($records);
    }

    private static function oaiDcFragment(string $title): string
    {
        return <<<XML
<oai_dc:dc xmlns:oai_dc="http://www.openarchives.org/OAI/2.0/oai_dc/"
           xmlns:dc="http://purl.org/dc/elements/1.1/"
           xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
           xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd">
    <dc:title>{$title}</dc:title>
</oai_dc:dc>
XML;
    }

    public function get(
        int $page,
        int $limit,
        ?Carbon $from = null,
        ?Carbon $until = null,
        ?string $set = null,
    ): ListResult {
        $filtered = $this->records
            ->when($from, fn ($c, $f) => $c->filter(fn (Record $r) => $r->datestamp->gte($f)))
            ->when($until, fn ($c, $u) => $c->filter(fn (Record $r) => $r->datestamp->lte($u)))
            ->when($set, fn ($c, $s) => $c->filter(fn (Record $r) => in_array($s, $r->sets, true)));

        $total = $filtered->count();
        $slice = $filtered->values()->slice($page * $limit, $limit)->values();

        return new ListResult(records: $slice, total: $total);
    }

    public function getRecordForId(string $identifier): ?Record
    {
        return $this->records->first(
            fn (Record $r) => $r->identifier->toString() === $identifier
        );
    }

    public function getEarliestDatestamp(): ?Carbon
    {
        if ($this->records->isEmpty()) {
            return null;
        }

        return $this->records
            ->map(fn (Record $r) => $r->datestamp)
            ->sort()
            ->first();
    }
}
