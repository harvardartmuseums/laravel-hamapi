<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Tests\Unit;

use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Harvardartmuseums\HamAPI\Exceptions\ApiRequestException;
use Harvardartmuseums\HamAPI\Exceptions\RecordNotFoundException;
use Harvardartmuseums\HamAPI\Tests\TestCase;
use Illuminate\Support\Facades\Http;

/**
 * The collection API reports most errors with HTTP 200 and an
 * {"error": "...", "status": N} body; the client must not treat them as data.
 */
class ErrorHandlingTest extends TestCase
{
    private function client(): HamApiClientInterface
    {
        return app(HamApiClientInterface::class);
    }

    public function test_not_found_body_throws_record_not_found(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Not found', 'status' => 404], 200)]);

        try {
            $this->client()->object(999999999);
            $this->fail('Expected RecordNotFoundException');
        } catch (RecordNotFoundException $e) {
            $this->assertSame(404, $e->getStatusCode());
            $this->assertStringContainsString('Not found', $e->getMessage());
        }
    }

    public function test_query_error_body_throws_with_body_status(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Result window is too large', 'status' => 400], 200)]);

        $this->expectException(ApiRequestException::class);
        $this->expectExceptionCode(400);

        $this->client()->objects(['page' => 1000]);
    }

    public function test_http_404_throws_record_not_found(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Not found. See the documentation.', 'status' => 404], 404)]);

        $this->expectException(RecordNotFoundException::class);

        $this->client()->get('tour');
    }

    public function test_client_errors_are_not_retried(): void
    {
        config(['hamapi.request.retry_delay' => 0]);
        app()->forgetInstance(HamApiClientInterface::class);
        Http::fake(['*' => Http::response(['error' => 'Unauthorized', 'status' => 401], 401)]);

        try {
            $this->client()->objects();
        } catch (ApiRequestException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }

        Http::assertSentCount(1);
    }

    public function test_server_errors_are_retried(): void
    {
        config(['hamapi.request.retry_delay' => 0]);
        app()->forgetInstance(HamApiClientInterface::class);
        Http::fake(['*' => Http::sequence()
            ->push(['error' => 'boom', 'status' => 503], 503)
            ->push(['info' => ['totalrecords' => 0], 'records' => []]),
        ]);

        $result = $this->client()->objects();

        $this->assertSame(0, $result['info']['totalrecords']);
        Http::assertSentCount(2);
    }

    public function test_scalar_section_responses_are_wrapped(): void
    {
        Http::fake(['*' => Http::response('"Self-Portrait"', 200)]);

        $this->assertSame(['value' => 'Self-Portrait'], $this->client()->get('object/1/title'));
    }
}
