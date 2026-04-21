<?php

namespace Ottosmops\OaiPmh\Services;

use Illuminate\Contracts\Encryption\StringEncrypter;
use RuntimeException;

/**
 * Encodes / decodes OAI-PMH resumption tokens as encrypted JSON
 * payloads (§3.5). Uses the Laravel Encrypter so the token is
 * opaque, integrity-checked, and tied to the consuming app's
 * APP_KEY — same APP_KEY → same tokens decodable across deploys.
 */
final class ResumptionTokenCodec
{
    public function __construct(private readonly StringEncrypter $encrypter) {}

    public function encode(ResumptionTokenState $state): string
    {
        return $this->encrypter->encryptString((string) json_encode($state->toArray()));
    }

    /**
     * Strict decode — throws on any error. Use in the happy path
     * where a missing/corrupt token should surface immediately.
     */
    public function decode(string $token): ResumptionTokenState
    {
        if ($token === '') {
            throw new RuntimeException('Empty resumption token');
        }

        try {
            $raw = $this->encrypter->decryptString($token);
        } catch (\Throwable $e) {
            throw new RuntimeException('Invalid or expired resumption token', previous: $e);
        }

        $data = json_decode($raw, true);
        if (! is_array($data)) {
            throw new RuntimeException('Malformed resumption token payload');
        }

        return ResumptionTokenState::fromArray($data);
    }

    /**
     * Safe decode — returns null instead of throwing. Used by the
     * controller to map failures to the OAI-PMH badResumptionToken
     * error response.
     */
    public function tryDecode(string $token): ?ResumptionTokenState
    {
        try {
            return $this->decode($token);
        } catch (RuntimeException) {
            return null;
        }
    }
}
