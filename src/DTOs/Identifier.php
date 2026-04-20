<?php

namespace Ottosmops\OaiPmh\DTOs;

use Stringable;

/**
 * OAI-PMH identifier following the oai-identifier recommendation
 * (https://www.openarchives.org/OAI/2.0/guidelines-oai-identifier.htm):
 *
 *   oai:<namespace-identifier>:<local-identifier>
 *
 * The `oai` scheme is the only one the package parses. Consumers that
 * use other identifier schemes bypass this DTO and work with raw strings.
 */
final class Identifier implements Stringable
{
    public function __construct(
        public readonly string $namespaceIdentifier,
        public readonly string $localIdentifier,
    ) {}

    public static function parse(string $raw): self
    {
        $parsed = self::tryParse($raw);
        if ($parsed === null) {
            throw new \InvalidArgumentException(
                "Invalid OAI identifier: {$raw}. Expected oai:<namespace>:<local>"
            );
        }

        return $parsed;
    }

    public static function tryParse(string $raw): ?self
    {
        $parts = explode(':', $raw, 3);
        if (count($parts) !== 3) {
            return null;
        }

        [$scheme, $namespace, $local] = $parts;
        if ($scheme !== 'oai' || $namespace === '' || $local === '') {
            return null;
        }

        return new self($namespace, $local);
    }

    public function toString(): string
    {
        return "oai:{$this->namespaceIdentifier}:{$this->localIdentifier}";
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
