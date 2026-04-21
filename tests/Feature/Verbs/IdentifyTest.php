<?php

namespace Ottosmops\OaiPmh\Tests\Feature\Verbs;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;

class IdentifyTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('oai-pmh.repository_name', 'Test Archive');
        $app['config']->set('oai-pmh.admin_email', ['admin@test.example']);
        $app['config']->set('oai-pmh.sample_identifier', 'oai:test.example:record-1');
        $app['config']->set('oai-pmh.metadataFormats', [
            'oai_dc' => [
                'repository' => InMemoryRepository::class,
                'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
            ],
        ]);

        $app->bind(InMemoryRepository::class, fn () => InMemoryRepository::withSampleData(5));
    }

    public function test_identify_has_all_mandatory_elements(): void
    {
        $body = $this->get('/oai?verb=Identify')->getContent();

        $this->assertStringContainsString('<repositoryName>Test Archive</repositoryName>', $body);
        $this->assertStringContainsString('<baseURL>http://localhost/oai</baseURL>', $body);
        $this->assertStringContainsString('<protocolVersion>2.0</protocolVersion>', $body);
        $this->assertStringContainsString('<adminEmail>admin@test.example</adminEmail>', $body);
        $this->assertStringContainsString('<earliestDatestamp>', $body);
        $this->assertStringContainsString('<deletedRecord>no</deletedRecord>', $body);
        $this->assertStringContainsString('<granularity>YYYY-MM-DDThh:mm:ssZ</granularity>', $body);
    }

    public function test_identify_sources_earliest_from_repository(): void
    {
        $body = $this->get('/oai?verb=Identify')->getContent();

        $this->assertStringContainsString('<earliestDatestamp>2026-04-02T00:00:00Z</earliestDatestamp>', $body);
    }

    public function test_identify_emits_sample_identifier(): void
    {
        $body = $this->get('/oai?verb=Identify')->getContent();

        $this->assertStringContainsString('<sampleIdentifier>oai:test.example:record-1</sampleIdentifier>', $body);
    }

    public function test_identify_request_attributes_echo_verb(): void
    {
        $body = $this->get('/oai?verb=Identify')->getContent();

        $this->assertStringContainsString('verb="Identify"', $body);
    }
}
