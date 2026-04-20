<?php

namespace Ottosmops\OaiPmh\Tests\Unit\DTOs;

use Carbon\Carbon;
use Ottosmops\OaiPmh\DTOs\Identifier;
use Ottosmops\OaiPmh\DTOs\Record;
use Ottosmops\OaiPmh\Tests\TestCase;

class RecordTest extends TestCase
{
    public function test_constructs_with_all_fields(): void
    {
        $id = new Identifier('archive.example', 'local-1');
        $record = new Record(
            identifier: $id,
            datestamp: Carbon::parse('2026-04-20T12:00:00Z'),
            sets: ['fonds', 'digital'],
            metadataXml: '<oai_dc:dc><dc:title>Test</dc:title></oai_dc:dc>',
        );

        $this->assertSame($id, $record->identifier);
        $this->assertSame('2026-04-20T12:00:00Z', $record->datestamp->toIso8601ZuluString());
        $this->assertSame(['fonds', 'digital'], $record->sets);
        $this->assertStringContainsString('<dc:title>Test', $record->metadataXml);
        $this->assertFalse($record->deleted);
    }

    public function test_deleted_record_has_no_metadata(): void
    {
        $record = Record::deleted(
            identifier: new Identifier('ns', 'id'),
            datestamp: Carbon::parse('2026-01-01T00:00:00Z'),
            sets: ['fonds'],
        );

        $this->assertTrue($record->deleted);
        $this->assertNull($record->metadataXml);
    }

    public function test_datestamp_iso8601_zulu_format(): void
    {
        $record = new Record(
            identifier: new Identifier('a', 'b'),
            datestamp: Carbon::parse('2026-04-20 14:30:00', 'Europe/Zurich'),
            sets: [],
            metadataXml: '<x/>',
        );

        $this->assertStringEndsWith('Z', $record->datestampIso8601());
    }
}
