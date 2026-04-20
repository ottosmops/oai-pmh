<?php

namespace Ottosmops\OaiPmh\Tests\Unit\DTOs;

use Ottosmops\OaiPmh\DTOs\MetadataPrefix;
use Ottosmops\OaiPmh\Tests\TestCase;

class MetadataPrefixTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('oai-pmh.metadataFormats', [
            'oai_dc' => [
                'repository' => 'App\\Fake\\OaiDcRepo',
                'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
            ],
        ]);
    }

    public function test_resolves_registered_prefix(): void
    {
        $mp = MetadataPrefix::resolve('oai_dc');

        $this->assertNotNull($mp);
        $this->assertSame('oai_dc', $mp->prefix);
        $this->assertSame('http://www.openarchives.org/OAI/2.0/oai_dc.xsd', $mp->schema);
        $this->assertSame('http://www.openarchives.org/OAI/2.0/oai_dc/', $mp->namespace);
        $this->assertSame('App\\Fake\\OaiDcRepo', $mp->repository);
    }

    public function test_unknown_prefix_returns_null(): void
    {
        $this->assertNull(MetadataPrefix::resolve('marc21'));
        $this->assertNull(MetadataPrefix::resolve(''));
    }

    public function test_all_returns_every_configured_format(): void
    {
        $all = MetadataPrefix::all();

        $this->assertCount(1, $all);
        $this->assertSame('oai_dc', $all[0]->prefix);
    }
}
