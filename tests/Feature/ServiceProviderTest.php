<?php

namespace Ottosmops\OaiPmh\Tests\Feature;

use Ottosmops\OaiPmh\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_config_is_merged(): void
    {
        $this->assertSame('YYYY-MM-DDThh:mm:ssZ', config('oai-pmh.granularity'));
        $this->assertSame('no', config('oai-pmh.deletedRecord'));
        $this->assertIsInt(config('oai-pmh.limit'));
        $this->assertIsInt(config('oai-pmh.limit_identifier'));
    }

    public function test_view_namespace_is_registered(): void
    {
        $this->assertTrue(
            view()->getFinder()->hasHintInformation('oai-pmh::anything')
        );
    }
}
