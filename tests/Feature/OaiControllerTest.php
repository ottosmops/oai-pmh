<?php

namespace Ottosmops\OaiPmh\Tests\Feature;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Tests\TestCase;

class OaiControllerTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class)->name('oai');
    }

    public function test_missing_verb_returns_bad_verb_error(): void
    {
        $response = $this->get('/oai');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $this->assertStringContainsString('<error code="badVerb"', $response->getContent());
    }

    public function test_unknown_verb_returns_bad_verb_error(): void
    {
        $response = $this->get('/oai?verb=Bogus');

        $response->assertOk();
        $this->assertStringContainsString('<error code="badVerb"', $response->getContent());
    }

    public function test_bad_verb_response_has_no_request_attributes(): void
    {
        $response = $this->get('/oai?verb=Bogus&extra=param');

        // Per §3.2, badVerb must emit `<request>` WITHOUT attributes
        $body = $response->getContent();
        $this->assertMatchesRegularExpression('#<request>http://[^<]+</request>#', $body);
        $this->assertStringNotContainsString('verb="Bogus"', $body);
    }

    public function test_post_and_get_behave_identically(): void
    {
        $get = $this->get('/oai?verb=Identify');
        $post = $this->post('/oai', ['verb' => 'Identify']);

        $this->assertSame(200, $get->status());
        $this->assertSame(200, $post->status());

        // Strip responseDate before comparison — it's always different
        $stripDate = fn (string $x) => preg_replace('#<responseDate>[^<]+</responseDate>#', '', $x);
        $this->assertSame(
            $stripDate($get->getContent()),
            $stripDate($post->getContent())
        );
    }

    public function test_response_has_xml_declaration_and_oai_pmh_root(): void
    {
        $response = $this->get('/oai?verb=Bogus');

        $body = $response->getContent();
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $body);
        $this->assertStringContainsString('<OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/"', $body);
        $this->assertStringContainsString('xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/', $body);
    }

    public function test_response_date_is_iso8601_zulu_with_seconds(): void
    {
        $response = $this->get('/oai?verb=Bogus');

        $body = $response->getContent();
        $this->assertMatchesRegularExpression(
            '#<responseDate>\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z</responseDate>#',
            $body
        );
    }
}
