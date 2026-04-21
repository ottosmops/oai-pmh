<?php

namespace Ottosmops\OaiPmh\Tests\Feature\Verbs;

use Ottosmops\OaiPmh\Http\Controllers\OaiController;
use Ottosmops\OaiPmh\Services\ResumptionTokenCodec;
use Ottosmops\OaiPmh\Services\ResumptionTokenState;
use Ottosmops\OaiPmh\Tests\Fixtures\InMemoryRepository;
use Ottosmops\OaiPmh\Tests\TestCase;

class ListRecordsTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->match(['get', 'post'], '/oai', OaiController::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('oai-pmh.limit', 3);
        $app['config']->set('oai-pmh.metadataFormats', [
            'oai_dc' => [
                'repository' => InMemoryRepository::class,
                'schema' => 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd',
                'namespace' => 'http://www.openarchives.org/OAI/2.0/oai_dc/',
            ],
        ]);

        $app->bind(InMemoryRepository::class, fn () => InMemoryRepository::withSampleData(10));
    }

    public function test_first_page_returns_limit_records(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc')->getContent();

        // 3 records, as limit=3
        $this->assertSame(3, substr_count($body, '<record>'));
        $this->assertStringContainsString('<resumptionToken', $body);
        $this->assertStringContainsString('completeListSize="10"', $body);
        $this->assertStringContainsString('cursor="0"', $body);
    }

    public function test_pagination_via_resumption_token(): void
    {
        // Page 1
        $page1 = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc');
        preg_match('#<resumptionToken[^>]*>([^<]+)</resumptionToken>#', $page1->getContent(), $m);
        $this->assertNotEmpty($m[1] ?? '');
        $token1 = $m[1];

        // Page 2
        $page2 = $this->get('/oai?verb=ListRecords&resumptionToken='.urlencode($token1))->getContent();
        $this->assertSame(3, substr_count($page2, '<record>'));
        $this->assertStringContainsString('cursor="3"', $page2);

        // Page 3
        preg_match('#<resumptionToken[^>]*>([^<]+)</resumptionToken>#', $page2, $m2);
        $token2 = $m2[1];
        $page3 = $this->get('/oai?verb=ListRecords&resumptionToken='.urlencode($token2))->getContent();
        $this->assertSame(3, substr_count($page3, '<record>'));
        $this->assertStringContainsString('cursor="6"', $page3);

        // Page 4 (last page, 1 record, empty token)
        preg_match('#<resumptionToken[^>]*>([^<]*)</resumptionToken>#', $page3, $m3);
        $token3 = $m3[1];
        $page4 = $this->get('/oai?verb=ListRecords&resumptionToken='.urlencode($token3))->getContent();
        $this->assertSame(1, substr_count($page4, '<record>'));
        // Final closing token per §3.5 — empty content but still emitted
        $this->assertMatchesRegularExpression(
            '#<resumptionToken[^>]*></resumptionToken>#',
            $page4
        );
    }

    public function test_date_filter_from_until(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc&from=2026-04-05&until=2026-04-07')->getContent();

        // Records 4, 5, 6 fall in this window (sample data: record-N is on 2026-04-01 + N days)
        $this->assertStringNotContainsString('<error', $body);
        $this->assertSame(3, substr_count($body, '<record>'));
        $this->assertStringContainsString('record-4', $body);
        $this->assertStringContainsString('record-5', $body);
        $this->assertStringContainsString('record-6', $body);
    }

    public function test_mixed_granularity_returns_badArgument(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc&from=2026-04-01&until=2026-04-07T12:00:00Z')->getContent();

        $this->assertStringContainsString('<error code="badArgument"', $body);
    }

    public function test_from_after_until_returns_badArgument(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc&from=2026-12-31&until=2026-01-01')->getContent();

        $this->assertStringContainsString('<error code="badArgument"', $body);
    }

    public function test_set_filter(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc&set=fonds')->getContent();

        // 5 of 10 sample records are in 'fonds' set
        $this->assertMatchesRegularExpression('#completeListSize="5"#', $body);
    }

    public function test_empty_result_returns_noRecordsMatch(): void
    {
        $body = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc&set=nonexistent')->getContent();

        $this->assertStringContainsString('<error code="noRecordsMatch"', $body);
    }

    public function test_bad_resumption_token(): void
    {
        $body = $this->get('/oai?verb=ListRecords&resumptionToken=garbage')->getContent();

        $this->assertStringContainsString('<error code="badResumptionToken"', $body);
    }

    public function test_resumption_token_with_exclusive_arg(): void
    {
        $codec = app(ResumptionTokenCodec::class);
        $token = $codec->encode(new ResumptionTokenState('oai_dc', 1, 3));

        $body = $this->get('/oai?verb=ListRecords&resumptionToken='.urlencode($token).'&metadataPrefix=oai_dc')->getContent();

        $this->assertStringContainsString('<error code="badArgument"', $body);
    }

    public function test_missing_metadataPrefix_and_token_returns_badArgument(): void
    {
        $body = $this->get('/oai?verb=ListRecords')->getContent();

        $this->assertStringContainsString('<error code="badArgument"', $body);
    }
}
