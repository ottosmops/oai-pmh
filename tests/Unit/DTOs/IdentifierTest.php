<?php

namespace Ottosmops\OaiPmh\Tests\Unit\DTOs;

use Ottosmops\OaiPmh\DTOs\Identifier;
use Ottosmops\OaiPmh\Tests\TestCase;

class IdentifierTest extends TestCase
{
    public function test_parses_oai_scheme_identifier(): void
    {
        $id = Identifier::parse('oai:archive.example.org:42');

        $this->assertSame('archive.example.org', $id->namespaceIdentifier);
        $this->assertSame('42', $id->localIdentifier);
        $this->assertSame('oai:archive.example.org:42', $id->toString());
    }

    public function test_parses_identifier_with_hyphens_in_local_part(): void
    {
        $id = Identifier::parse('oai:kr.anton.ch:kr-objects-1003');

        $this->assertSame('kr.anton.ch', $id->namespaceIdentifier);
        $this->assertSame('kr-objects-1003', $id->localIdentifier);
    }

    public function test_to_string_round_trips(): void
    {
        $raw = 'oai:ns.example:local-123';
        $this->assertSame($raw, Identifier::parse($raw)->toString());
    }

    public function test_invalid_identifier_returns_null(): void
    {
        $this->assertNull(Identifier::tryParse(''));
        $this->assertNull(Identifier::tryParse('notAnIdentifier'));
        $this->assertNull(Identifier::tryParse('oai:only-two-parts'));
        $this->assertNull(Identifier::tryParse('wrongscheme:ns:local'));
    }

    public function test_parse_throws_on_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Identifier::parse('nope');
    }

    public function test_stringable_interface(): void
    {
        $id = Identifier::parse('oai:a.b:c');
        $this->assertSame('oai:a.b:c', (string) $id);
    }
}
