<?php

namespace Ottosmops\OaiPmh\Tests\Feature\Verbs;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;

class GetRecordTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('oai-pmh.metadataFormats', [
            'oai_dc' => [
                'repository' => InMemoryRepository::class,
                'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
            ],
        ]);

        $app->bind(InMemoryRepository::class, fn () => InMemoryRepository::withSampleData(5));
    }

    public function test_returns_existing_record(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:example.org:record-2')->getContent();

        $this->assertStringContainsString('<identifier>oai:example.org:record-2</identifier>', $body);
        $this->assertStringContainsString('<datestamp>', $body);
        $this->assertStringContainsString('<metadata>', $body);
        $this->assertStringContainsString('Record 2', $body);
    }

    public function test_unknown_identifier_returns_idDoesNotExist(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:example.org:unknown')->getContent();

        $this->assertStringContainsString('<error code="idDoesNotExist"', $body);
    }

    public function test_missing_identifier_returns_badArgument(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc')->getContent();

        $this->assertStringContainsString('<error code="badArgument"', $body);
    }

    public function test_missing_metadataPrefix_returns_badArgument(): void
    {
        $body = $this->get('/oai?verb=GetRecord&identifier=oai:example.org:record-1')->getContent();

        $this->assertStringContainsString('<error code="badArgument"', $body);
    }

    public function test_unknown_metadataPrefix_returns_cannotDisseminateFormat(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=marc21&identifier=oai:example.org:record-1')->getContent();

        $this->assertStringContainsString('<error code="cannotDisseminateFormat"', $body);
    }
}
