<?php

namespace Ottosmops\OaiPmh\DTOs;

use Carbon\Carbon;

/**
 * A single OAI-PMH record as returned by a repository.
 *
 * `metadataXml` is a pre-rendered XML fragment (no XML declaration).
 * Repositories produce it however they like — DublinCore serialiser,
 * pre-rendered EAD file, XSLT transform, anything.
 *
 * For deleted records (§2.5.1) construct via Record::deleted(), which
 * leaves metadataXml null; the view then emits
 * <header status="deleted"> without <metadata>.
 */
final class Record
{
    public function __construct(
        public readonly Identifier $identifier,
        public readonly Carbon $datestamp,
        /** @var array<int, string> */
        public readonly array $sets,
        public readonly ?string $metadataXml,
        public readonly bool $deleted = false,
    ) {}

    public static function deleted(
        Identifier $identifier,
        Carbon $datestamp,
        array $sets = [],
    ): self {
        return new self(
            identifier: $identifier,
            datestamp: $datestamp,
            sets: $sets,
            metadataXml: null,
            deleted: true,
        );
    }

    public function datestampIso8601(): string
    {
        return $this->datestamp->clone()->utc()->toIso8601ZuluString();
    }
}
