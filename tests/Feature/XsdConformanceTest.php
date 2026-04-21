<?php

namespace Ottosmops\OaiPmh\Tests\Feature;

use DOMDocument;
use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;

/**
 * Validates every verb + error response against the upstream
 * OAI-PMH 2.0 XSD (cached in tests/Fixtures/OAI-PMH.xsd).
 *
 * If this test breaks, the package no longer emits spec-compliant
 * XML — block the release until fixed.
 */
class XsdConformanceTest extends TestCase
{
    private const XSD_PATH = __DIR__.'/../Fixtures/OAI-PMH.xsd';

    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('oai-pmh.repository_name', 'XSD Test Archive');
        $app['config']->set('oai-pmh.admin_email', ['admin@test.example']);
        $app['config']->set('oai-pmh.sample_identifier', 'oai:test.example:record-1');
        $app['config']->set('oai-pmh.sets', [
            ['spec' => 'fonds', 'name' => 'Fonds'],
        ]);
        $app['config']->set('oai-pmh.metadataFormats', [
            'oai_dc' => [
                'repository' => InMemoryRepository::class,
                'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
            ],
        ]);

        $app->bind(InMemoryRepository::class, fn () => InMemoryRepository::withSampleData(5));
    }

    private function assertValidAgainstXsd(string $xml): void
    {
        $doc = new DOMDocument;
        $loaded = $doc->loadXML($xml);
        $this->assertTrue($loaded, 'Response is not well-formed XML');

        libxml_use_internal_errors(true);
        libxml_clear_errors();

        $isValid = $doc->schemaValidate(self::XSD_PATH);

        $errors = libxml_get_errors();
        libxml_clear_errors();

        if (! $isValid) {
            $messages = array_map(
                fn ($e) => trim($e->message).' (line '.$e->line.')',
                $errors,
            );
            $this->fail("Response failed XSD validation:\n  - ".implode("\n  - ", $messages)."\n\nBody:\n".$xml);
        }

        $this->assertTrue(true);
    }

    public function test_identify_validates(): void
    {
        $body = $this->get('/oai?verb=Identify')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_list_metadata_formats_validates(): void
    {
        $body = $this->get('/oai?verb=ListMetadataFormats')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_list_sets_validates(): void
    {
        $body = $this->get('/oai?verb=ListSets')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_get_record_validates(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:example.org:record-1')
            ->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_list_records_validates(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_list_identifiers_validates(): void
    {
        $body = $this->get('/oai?verb=ListIdentifiers&metadataPrefix=oai_dc')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_bad_verb_error_validates(): void
    {
        $body = $this->get('/oai?verb=Bogus')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_bad_argument_error_validates(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc')->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_id_does_not_exist_error_validates(): void
    {
        $body = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:example.org:unknown')
            ->getContent();
        $this->assertValidAgainstXsd($body);
    }

    public function test_no_records_match_error_validates(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc&set=nonexistent')->getContent();
        $this->assertValidAgainstXsd($body);
    }
}
