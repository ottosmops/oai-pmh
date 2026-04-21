<?php

namespace Ottosmops\OaiPmh\Tests\Unit\Contracts;

use Carbon\Carbon;
use Ottosmops\OaiPmh\Contracts\OaiRepositoryContract;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;
use ReflectionMethod;

class OaiRepositoryContractTest extends TestCase
{
    public function test_in_memory_repository_implements_contract(): void
    {
        $this->assertInstanceOf(OaiRepositoryContract::class, new InMemoryRepository);
    }

    public function test_contract_has_three_methods_with_expected_signatures(): void
    {
        $methods = [
            'get' => ['page', 'limit', 'from', 'until', 'set'],
            'getRecordForId' => ['identifier'],
            'getEarliestDatestamp' => [],
        ];

        foreach ($methods as $name => $expectedParams) {
            $m = new ReflectionMethod(OaiRepositoryContract::class, $name);
            $actual = array_map(fn ($p) => $p->getName(), $m->getParameters());
            $this->assertSame($expectedParams, $actual, "Parameters of {$name} mismatch");
        }
    }

    public function test_sample_data_helper_produces_varied_records(): void
    {
        $repo = InMemoryRepository::withSampleData(10);
        $result = $repo->get(page: 0, limit: 100);

        $this->assertSame(10, $result->total);
        $this->assertCount(10, $result->records);
    }

    public function test_pagination_returns_correct_slice(): void
    {
        $repo = InMemoryRepository::withSampleData(10);

        $page0 = $repo->get(0, 3);
        $page1 = $repo->get(1, 3);
        $page3 = $repo->get(3, 3);

        $this->assertCount(3, $page0->records);
        $this->assertCount(3, $page1->records);
        $this->assertCount(1, $page3->records);
        $this->assertSame(10, $page0->total);
        $this->assertSame(10, $page3->total);
    }

    public function test_set_filter(): void
    {
        $repo = InMemoryRepository::withSampleData(10);

        $result = $repo->get(0, 100, set: 'fonds');

        $this->assertSame(5, $result->total);
        foreach ($result->records as $record) {
            $this->assertContains('fonds', $record->sets);
        }
    }

    public function test_date_filter(): void
    {
        $repo = InMemoryRepository::withSampleData(10);

        $from = Carbon::parse('2026-04-05T00:00:00Z');
        $until = Carbon::parse('2026-04-07T23:59:59Z');

        $result = $repo->get(0, 100, from: $from, until: $until);

        $this->assertLessThanOrEqual(3, $result->total);
        foreach ($result->records as $record) {
            $this->assertTrue($record->datestamp->between($from, $until));
        }
    }

    public function test_get_record_for_id_existing(): void
    {
        $repo = InMemoryRepository::withSampleData(3);

        $record = $repo->getRecordForId('oai:example.org:record-2');
        $this->assertNotNull($record);
        $this->assertSame('record-2', $record->identifier->localIdentifier);
    }

    public function test_get_record_for_id_missing_returns_null(): void
    {
        $repo = InMemoryRepository::withSampleData(3);

        $this->assertNull($repo->getRecordForId('oai:example.org:unknown'));
    }

    public function test_earliest_datestamp(): void
    {
        $repo = InMemoryRepository::withSampleData(5);
        $earliest = $repo->getEarliestDatestamp();

        $this->assertNotNull($earliest);
        $this->assertSame('2026-04-02T00:00:00+00:00', $earliest->toIso8601String());
    }

    public function test_earliest_datestamp_null_for_empty_repo(): void
    {
        $repo = new InMemoryRepository;
        $this->assertNull($repo->getEarliestDatestamp());
    }
}
