<?php

namespace Ottosmops\OaiPmh\Tests\Feature\Verbs;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\TestCase;

class ListSetsTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class);
    }

    public function test_empty_sets_config_returns_noSetHierarchy(): void
    {
        config()->set('oai-pmh.sets', []);

        $body = $this->get('/oai?verb=ListSets')->getContent();

        $this->assertStringContainsString('<error code="noSetHierarchy"', $body);
    }

    public function test_configured_sets_are_listed(): void
    {
        config()->set('oai-pmh.sets', [
            ['spec' => 'fonds', 'name' => 'Fonds'],
            ['spec' => 'fonds:archival', 'name' => 'Archival Fonds', 'description' => 'A subset'],
        ]);

        $body = $this->get('/oai?verb=ListSets')->getContent();

        $this->assertStringContainsString('<setSpec>fonds</setSpec>', $body);
        $this->assertStringContainsString('<setName>Fonds</setName>', $body);
        $this->assertStringContainsString('<setSpec>fonds:archival</setSpec>', $body);
        $this->assertStringContainsString('<setName>Archival Fonds</setName>', $body);
        $this->assertStringContainsString('<setDescription>', $body);
    }
}
