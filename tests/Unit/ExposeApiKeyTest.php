<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Tests\Unit;

use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Harvardartmuseums\HamAPI\Exceptions\ApiRequestException;
use Harvardartmuseums\HamAPI\Facades\HamApi;
use Harvardartmuseums\HamAPI\Facades\Objects;
use Harvardartmuseums\HamAPI\Tests\TestCase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The API key is hidden from paging links, logs and exceptions, except in the
 * local environment (or when hamapi.expose_api_key is set) for debugging.
 */
class ExposeApiKeyTest extends TestCase
{
    private const KEY = 'SECRET-KEY';

    /** @var array<int, MessageLogged> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['hamapi.api_key' => self::KEY, 'hamapi.logging.enabled' => true]);
        Log::listen(fn (MessageLogged $m) => $this->logged[] = $m);
    }

    private function useEnvironment(string $env, ?bool $expose = null): void
    {
        $this->app['env'] = $env;
        config(['hamapi.expose_api_key' => $expose]);
        app()->forgetInstance(HamApiClientInterface::class);
        HamApi::clearResolvedInstances();
    }

    private function fakeListWithLinks(): void
    {
        Http::fake(['*' => Http::response([
            'info' => [
                'totalrecords' => 3,
                'next' => 'https://api.harvardartmuseums.org/object?apikey='.self::KEY.'&size=1&page=2',
            ],
            'records' => [['id' => 1]],
        ])]);
    }

    private function loggedText(): string
    {
        return json_encode(array_map(fn ($m) => [$m->level, $m->message, $m->context], $this->logged));
    }

    public function test_key_is_hidden_outside_local(): void
    {
        $this->useEnvironment('production');
        $this->fakeListWithLinks();

        $response = Objects::classification('Prints')->get();

        $this->assertSame('https://api.harvardartmuseums.org/object?size=1&page=2', $response->getNextUrl());
        $this->assertStringNotContainsString(self::KEY, $this->loggedText());
        $this->assertStringContainsString('/object?classification=Prints', $this->loggedText());
        // The raw client array is cleaned too.
        $this->assertStringNotContainsString(self::KEY, json_encode(HamApi::objects()));
    }

    public function test_key_is_exposed_in_local_for_debugging(): void
    {
        $this->useEnvironment('local');
        $this->fakeListWithLinks();

        $response = Objects::classification('Prints')->get();

        $this->assertStringContainsString('apikey='.self::KEY, (string) $response->getNextUrl());
        $request = collect($this->logged)->first(fn ($m) => $m->message === 'HAM API Request');
        $this->assertSame(self::KEY, $request->context['params']['apikey']);
        $this->assertStringContainsString('apikey='.self::KEY, $request->context['url']);
    }

    public function test_exceptions_carry_the_request_url(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Not found', 'status' => 404])]);

        $this->useEnvironment('local');
        try {
            Objects::find(999);
            $this->fail('Expected exception');
        } catch (ApiRequestException $e) {
            $this->assertSame('https://api.harvardartmuseums.org/object/999?apikey='.self::KEY, $e->getRequestUrl());
        }

        $this->useEnvironment('production');
        try {
            Objects::find(999);
            $this->fail('Expected exception');
        } catch (ApiRequestException $e) {
            $this->assertSame('https://api.harvardartmuseums.org/object/999', $e->getRequestUrl());
        }

        // Not-found is logged as a warning (with the URL), not an error.
        $error = collect($this->logged)->last(fn ($m) => $m->message === 'HAM API Error');
        $this->assertSame('warning', $error->level);
        $this->assertSame('https://api.harvardartmuseums.org/object/999', $error->context['url']);
    }

    public function test_config_overrides_the_environment_default(): void
    {
        $this->useEnvironment('local', expose: false);
        $this->fakeListWithLinks();
        $this->assertStringNotContainsString(self::KEY, (string) Objects::query()->get()->getNextUrl());

        $this->useEnvironment('staging', expose: true);
        $this->assertStringContainsString(self::KEY, (string) Objects::query()->get()->getNextUrl());
    }
}
