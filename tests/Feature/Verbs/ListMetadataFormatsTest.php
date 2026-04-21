<?php

namespace Ottosmops\OaiPmh\Tests\Feature\Verbs;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;

class ListMetadataFormatsTest extends TestCase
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

        $app->bind(InMemoryRepository::class, fn () => InMemoryRepository::withSampleData(3));
    }

    public function test_lists_all_registered_formats(): void
    {
        $body = $this->get('/oai?verb=ListMetadataFormats')->getContent();

        $this->assertStringContainsString('<metadataPrefix>oai_dc</metadataPrefix>', $body);
        $this->assertStringContainsString('<schema>http://www.openarchives.org/OAI/2.0/oai_dc.xsd</schema>', $body);
        $this->assertStringContainsString('<metadataNamespace>http://www.openarchives.org/OAI/2.0/oai_dc/</metadataNamespace>', $body);
    }

    public function test_empty_formats_config_returns_noMetadataFormats(): void
    {
        config()->set('oai-pmh.metadataFormats', []);

        $body = $this->get('/oai?verb=ListMetadataFormats')->getContent();

        $this->assertStringContainsString('<error code="noMetadataFormats"', $body);
    }

    public function test_identifier_with_matching_record_returns_formats(): void
    {
        $body = $this->get('/oai?verb=ListMetadataFormats&identifier=oai:example.org:record-1')->getContent();

        $this->assertStringContainsString('<metadataPrefix>oai_dc</metadataPrefix>', $body);
    }

    public function test_identifier_with_no_matching_record_returns_idDoesNotExist(): void
    {
        $body = $this->get('/oai?verb=ListMetadataFormats&identifier=oai:example.org:not-there')->getContent();

        $this->assertStringContainsString('<error code="idDoesNotExist"', $body);
    }
}
