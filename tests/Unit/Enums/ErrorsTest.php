<?php

namespace Ottosmops\OaiPmh\Tests\Unit\Enums;

use Ottosmops\OaiPmh\Enums\Errors;
use Ottosmops\OaiPmh\Tests\TestCase;

class ErrorsTest extends TestCase
{
    public function test_all_eight_oai_pmh_error_codes_are_present(): void
    {
        $expected = [
            'badArgument',
            'badResumptionToken',
            'badVerb',
            'cannotDisseminateFormat',
            'idDoesNotExist',
            'noMetadataFormats',
            'noRecordsMatch',
            'noSetHierarchy',
        ];

        $actual = array_map(fn (Errors $e) => $e->name, Errors::cases());
        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);
    }

    public function test_each_case_carries_a_human_readable_message(): void
    {
        foreach (Errors::cases() as $case) {
            $this->assertNotEmpty($case->value, "{$case->name} has no message");
            $this->assertGreaterThan(20, strlen($case->value), "{$case->name} message suspiciously short");
        }
    }

    public function test_bad_argument_message_matches_oai_pmh_spec(): void
    {
        $this->assertStringContainsString('illegal arguments', Errors::badArgument->value);
    }
}
