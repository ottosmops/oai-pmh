<?php

namespace Ottosmops\OaiPmh\Tests\Unit\Enums;

use Ottosmops\OaiPmh\Enums\Verbs;
use Ottosmops\OaiPmh\Tests\TestCase;

class VerbsTest extends TestCase
{
    public function test_all_six_oai_pmh_verbs_are_present(): void
    {
        $expected = ['GetRecord', 'Identify', 'ListIdentifiers', 'ListMetadataFormats', 'ListRecords', 'ListSets'];
        $actual = array_map(fn (Verbs $v) => $v->value, Verbs::cases());
        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);
    }

    public function test_values_returns_array_of_strings(): void
    {
        $values = Verbs::values();

        $this->assertIsArray($values);
        $this->assertCount(6, $values);
        foreach ($values as $v) {
            $this->assertIsString($v);
        }
    }

    public function test_try_from_resolves_known_verb(): void
    {
        $this->assertSame(Verbs::Identify, Verbs::tryFrom('Identify'));
    }

    public function test_try_from_returns_null_for_unknown_verb(): void
    {
        $this->assertNull(Verbs::tryFrom('Bogus'));
        $this->assertNull(Verbs::tryFrom(''));
    }
}
