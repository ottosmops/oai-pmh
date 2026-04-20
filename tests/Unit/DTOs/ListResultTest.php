<?php

namespace Ottosmops\OaiPmh\Tests\Unit\DTOs;

use Illuminate\Support\Collection;
use Ottosmops\OaiPmh\DTOs\ListResult;
use Ottosmops\OaiPmh\Tests\TestCase;

class ListResultTest extends TestCase
{
    public function test_constructs_with_records_and_total(): void
    {
        $result = new ListResult(records: collect(['a', 'b']), total: 42);

        $this->assertInstanceOf(Collection::class, $result->records);
        $this->assertCount(2, $result->records);
        $this->assertSame(42, $result->total);
    }

    public function test_empty_helper(): void
    {
        $result = ListResult::empty();

        $this->assertTrue($result->records->isEmpty());
        $this->assertSame(0, $result->total);
    }

    public function test_is_empty_helper(): void
    {
        $this->assertTrue(ListResult::empty()->isEmpty());
        $this->assertFalse((new ListResult(collect([1]), 1))->isEmpty());
    }
}
