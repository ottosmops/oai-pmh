<?php

namespace Ottosmops\OaiPmh\Enums;

/**
 * The six OAI-PMH 2.0 verbs (§4).
 */
enum Verbs: string
{
    case GetRecord = 'GetRecord';
    case Identify = 'Identify';
    case ListIdentifiers = 'ListIdentifiers';
    case ListMetadataFormats = 'ListMetadataFormats';
    case ListRecords = 'ListRecords';
    case ListSets = 'ListSets';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $v) => $v->value, self::cases());
    }
}
