<?php

namespace Ottosmops\OaiPmh\DTOs;

use Illuminate\Support\Facades\Config;

/**
 * A metadataFormat entry registered in `config('oai-pmh.metadataFormats')`.
 *
 * `prefix` is the wire-level `metadataPrefix` argument used in requests.
 * `repository` is the fully-qualified class name of the
 * `OaiRepositoryContract` implementation that serves this format.
 */
final class MetadataPrefix
{
    public function __construct(
        public readonly string $prefix,
        public readonly string $schema,
        public readonly string $namespace,
        public readonly string $repository,
    ) {}

    public static function resolve(string $prefix): ?self
    {
        if ($prefix === '') {
            return null;
        }

        /** @var array<string, array{repository: string, schema: string, namespace: string}> $formats */
        $formats = Config::get('oai-pmh.metadataFormats', []);
        if (! isset($formats[$prefix])) {
            return null;
        }

        $entry = $formats[$prefix];

        return new self(
            prefix: $prefix,
            schema: $entry['schema'] ?? '',
            namespace: $entry['namespace'] ?? '',
            repository: $entry['repository'] ?? '',
        );
    }

    /**
     * Every registered metadataFormat, in config order.
     *
     * @return array<int, self>
     */
    public static function all(): array
    {
        /** @var array<string, array{repository: string, schema: string, namespace: string}> $formats */
        $formats = Config::get('oai-pmh.metadataFormats', []);

        $out = [];
        foreach (array_keys($formats) as $prefix) {
            $resolved = self::resolve($prefix);
            if ($resolved !== null) {
                $out[] = $resolved;
            }
        }

        return $out;
    }
}
