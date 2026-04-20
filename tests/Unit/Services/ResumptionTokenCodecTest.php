<?php

namespace Ottosmops\OaiPmh\Tests\Unit\Services;

use Ottosmops\OaiPmh\Services\ResumptionTokenCodec;
use Ottosmops\OaiPmh\Services\ResumptionTokenState;
use Ottosmops\OaiPmh\Tests\TestCase;

class ResumptionTokenCodecTest extends TestCase
{
    public function test_encodes_and_decodes_round_trip(): void
    {
        $state = new ResumptionTokenState(
            metadataPrefix: 'oai_dc',
            page: 2,
            limit: 50,
            from: '2026-01-01',
            until: '2026-12-31',
            set: 'fonds',
        );

        $codec = app(ResumptionTokenCodec::class);
        $token = $codec->encode($state);

        $this->assertNotEmpty($token);
        $this->assertNotSame($token, json_encode($state)); // must be encrypted, not plaintext

        $decoded = $codec->decode($token);

        $this->assertSame('oai_dc', $decoded->metadataPrefix);
        $this->assertSame(2, $decoded->page);
        $this->assertSame(50, $decoded->limit);
        $this->assertSame('2026-01-01', $decoded->from);
        $this->assertSame('2026-12-31', $decoded->until);
        $this->assertSame('fonds', $decoded->set);
    }

    public function test_decodes_null_values(): void
    {
        $state = new ResumptionTokenState(metadataPrefix: 'oai_dc', page: 0, limit: 10);

        $codec = app(ResumptionTokenCodec::class);
        $decoded = $codec->decode($codec->encode($state));

        $this->assertNull($decoded->from);
        $this->assertNull($decoded->until);
        $this->assertNull($decoded->set);
    }

    public function test_tampered_token_throws(): void
    {
        $this->expectException(\RuntimeException::class);

        app(ResumptionTokenCodec::class)->decode('not-a-valid-token');
    }

    public function test_empty_token_throws(): void
    {
        $this->expectException(\RuntimeException::class);

        app(ResumptionTokenCodec::class)->decode('');
    }

    public function test_try_decode_returns_null_for_invalid(): void
    {
        $codec = app(ResumptionTokenCodec::class);

        $this->assertNull($codec->tryDecode('garbage'));
        $this->assertNull($codec->tryDecode(''));
    }

    public function test_try_decode_returns_state_for_valid(): void
    {
        $codec = app(ResumptionTokenCodec::class);
        $token = $codec->encode(new ResumptionTokenState(metadataPrefix: 'ead', page: 0, limit: 5));

        $state = $codec->tryDecode($token);

        $this->assertNotNull($state);
        $this->assertSame('ead', $state->metadataPrefix);
    }
}
