<?php

namespace Ottosmops\OaiPmh\Tests\Unit\Services;

use Ottosmops\OaiPmh\Services\DateGranularity;
use Ottosmops\OaiPmh\Tests\TestCase;

class DateGranularityTest extends TestCase
{
    public function test_detects_day_granularity(): void
    {
        $this->assertSame(DateGranularity::DAY, DateGranularity::detect('2026-04-20'));
    }

    public function test_detects_second_granularity(): void
    {
        $this->assertSame(DateGranularity::SECOND, DateGranularity::detect('2026-04-20T12:30:45Z'));
    }

    public function test_malformed_returns_null(): void
    {
        $this->assertNull(DateGranularity::detect('2026/04/20'));
        $this->assertNull(DateGranularity::detect('2026-04-20T12:30:45'));
        $this->assertNull(DateGranularity::detect(''));
        $this->assertNull(DateGranularity::detect('yesterday'));
    }

    public function test_parse_day_returns_start_of_day_for_from(): void
    {
        $carbon = DateGranularity::parse('2026-04-20', asFrom: true);

        $this->assertNotNull($carbon);
        $this->assertSame('2026-04-20T00:00:00+00:00', $carbon->toIso8601String());
    }

    public function test_parse_day_returns_end_of_day_for_until(): void
    {
        $carbon = DateGranularity::parse('2026-04-20', asFrom: false);

        $this->assertNotNull($carbon);
        $this->assertSame('2026-04-20T23:59:59', substr($carbon->toIso8601String(), 0, 19));
    }

    public function test_parse_second_granularity_preserves_time(): void
    {
        $carbon = DateGranularity::parse('2026-04-20T12:30:45Z', asFrom: true);

        $this->assertNotNull($carbon);
        $this->assertSame('2026-04-20T12:30:45+00:00', $carbon->toIso8601String());
    }

    public function test_parse_invalid_returns_null(): void
    {
        $this->assertNull(DateGranularity::parse('bogus', asFrom: true));
    }

    public function test_same_granularity_check(): void
    {
        $this->assertTrue(DateGranularity::sameGranularity('2026-01-01', '2026-12-31'));
        $this->assertTrue(DateGranularity::sameGranularity('2026-01-01T00:00:00Z', '2026-12-31T23:59:59Z'));
        $this->assertFalse(DateGranularity::sameGranularity('2026-01-01', '2026-12-31T23:59:59Z'));
    }
}
