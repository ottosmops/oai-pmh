<?php

namespace Ottosmops\OaiPmh\Tests\Feature\Verbs;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;

class ListIdentifiersTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('oai-pmh.limit_identifier', 7);
        $app['config']->set('oai-pmh.metadataFormats', [
            'oai_dc' => [
                'repository' => InMemoryRepository::class,
                'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
            ],
        ]);

        $app->bind(InMemoryRepository::class, fn () => InMemoryRepository::withSampleData(10));
    }

    public function test_emits_headers_not_metadata(): void
    {
        $body = $this->get('/oai?verb=ListIdentifiers&metadataPrefix=oai_dc')->getContent();

        $this->assertStringContainsString('<header>', $body);
        $this->assertStringContainsString('<identifier>', $body);
        $this->assertStringContainsString('<datestamp>', $body);
        $this->assertStringNotContainsString('<metadata>', $body);
        $this->assertStringNotContainsString('<record>', $body);
    }

    public function test_uses_limit_identifier_not_limit(): void
    {
        // limit_identifier=7 in config → first page has 7 headers
        $body = $this->get('/oai?verb=ListIdentifiers&metadataPrefix=oai_dc')->getContent();

        $this->assertSame(7, substr_count($body, '<header>'));
    }
}
