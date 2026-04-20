<?php

namespace Ottosmops\OaiPmh\Services;

/**
 * The payload carried inside an encrypted OAI-PMH resumption token.
 * Immutable DTO; serialisation is the codec's responsibility.
 */
final class ResumptionTokenState
{
    public function __construct(
        public readonly string $metadataPrefix,
        public readonly int $page,
        public readonly int $limit,
        public readonly ?string $from = null,
        public readonly ?string $until = null,
        public readonly ?string $set = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'metadataPrefix' => $this->metadataPrefix,
            'page' => $this->page,
            'limit' => $this->limit,
            'from' => $this->from,
            'until' => $this->until,
            'set' => $this->set,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            metadataPrefix: (string) ($data['metadataPrefix'] ?? ''),
            page: (int) ($data['page'] ?? 0),
            limit: (int) ($data['limit'] ?? 0),
            from: isset($data['from']) ? (string) $data['from'] : null,
            until: isset($data['until']) ? (string) $data['until'] : null,
            set: isset($data['set']) ? (string) $data['set'] : null,
        );
    }
}
