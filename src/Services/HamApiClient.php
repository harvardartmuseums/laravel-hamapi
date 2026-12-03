<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Services;

use Harvardartmuseums\HamAPI\Contracts\HamApiClientInterface;
use Harvardartmuseums\HamAPI\DTOs\ApiResponse;
use Harvardartmuseums\HamAPI\Exceptions\ApiKeyMissingException;
use Harvardartmuseums\HamAPI\Exceptions\ApiRequestException;
use Harvardartmuseums\HamAPI\Exceptions\RecordNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HamApiClient implements HamApiClientInterface
{
    private array $config;
    private string $apiKey;
    private string $baseUrl;
    private bool $exposeApiKey;

    /**
     * Create a new API client instance.
     *
     * @throws ApiKeyMissingException
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->apiKey = $config['api_key'] ?? '';
        $this->baseUrl = rtrim($config['base_url'] ?? 'https://api.harvardartmuseums.org', '/');
        $this->exposeApiKey = (bool) ($config['expose_api_key'] ?? false);

        if (empty($this->apiKey)) {
            throw new ApiKeyMissingException();
        }
    }

    /**
     * Build a fresh HTTP request for each call.
     *
     * Building per request (rather than once in the constructor) keeps the
     * singleton safe in long-running workers and lets Http::fake() registered
     * after the client was resolved take effect.
     */
    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->timeout($this->config['request']['timeout'] ?? 30)
            ->retry(
                (int) ($this->config['request']['retry_times'] ?? 3),
                (int) ($this->config['request']['retry_delay'] ?? 100),
                fn (\Throwable $e): bool => self::isTransient($e),
                false
            )
            ->withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => 'Laravel HAM API Client',
            ]);
    }

    /**
     * Return a copy of this client that always hits the API, skipping the cache.
     *
     * Use this for sync/refresh jobs where stale responses are not acceptable.
     */
    public function withoutCache(): static
    {
        $clone = clone $this;
        $clone->config['cache']['enabled'] = false;

        return $clone;
    }

    /**
     * Only connection failures, rate limiting and server errors are worth retrying.
     * Validation (400), auth (401/403) and not-found (404) errors never succeed on retry.
     */
    private static function isTransient(\Throwable $e): bool
    {
        if ($e instanceof ConnectionException) {
            return true;
        }

        if ($e instanceof RequestException) {
            $status = $e->response->status();

            return $status === 429 || $status >= 500;
        }

        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function objects(array $params = []): array
    {
        return $this->getCollection('object', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function object(int|string $id, array $params = []): array
    {
        return $this->getResource('object', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function exhibitions(array $params = []): array
    {
        return $this->getCollection('exhibition', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function exhibition(int|string $id, array $params = []): array
    {
        return $this->getResource('exhibition', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function publications(array $params = []): array
    {
        return $this->getCollection('publication', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function publication(int|string $id, array $params = []): array
    {
        return $this->getResource('publication', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function galleries(array $params = []): array
    {
        return $this->getCollection('gallery', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function gallery(int|string $id, array $params = []): array
    {
        return $this->getResource('gallery', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function people(array $params = []): array
    {
        return $this->getCollection('person', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function person(int|string $id, array $params = []): array
    {
        return $this->getResource('person', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function classifications(array $params = []): array
    {
        return $this->getCollection('classification', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function classification(int|string $id, array $params = []): array
    {
        return $this->getResource('classification', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function periods(array $params = []): array
    {
        return $this->getCollection('period', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function period(int|string $id, array $params = []): array
    {
        return $this->getResource('period', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function cultures(array $params = []): array
    {
        return $this->getCollection('culture', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function culture(int|string $id, array $params = []): array
    {
        return $this->getResource('culture', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function mediums(array $params = []): array
    {
        return $this->getCollection('medium', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function medium(int|string $id, array $params = []): array
    {
        return $this->getResource('medium', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function techniques(array $params = []): array
    {
        return $this->getCollection('technique', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function technique(int|string $id, array $params = []): array
    {
        return $this->getResource('technique', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function worktypes(array $params = []): array
    {
        return $this->getCollection('worktype', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function worktype(int|string $id, array $params = []): array
    {
        return $this->getResource('worktype', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function places(array $params = []): array
    {
        return $this->getCollection('place', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function place(int|string $id, array $params = []): array
    {
        return $this->getResource('place', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function centuries(array $params = []): array
    {
        return $this->getCollection('century', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function century(int|string $id, array $params = []): array
    {
        return $this->getResource('century', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function colors(array $params = []): array
    {
        return $this->getCollection('color', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function color(int|string $id, array $params = []): array
    {
        return $this->getResource('color', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function spectra(array $params = []): array
    {
        return $this->getCollection('spectrum', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function spectrum(int|string $id, array $params = []): array
    {
        return $this->getResource('spectrum', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function groups(array $params = []): array
    {
        return $this->getCollection('group', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function group(int|string $id, array $params = []): array
    {
        return $this->getResource('group', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function images(array $params = []): array
    {
        return $this->getCollection('image', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function image(int|string $id, array $params = []): array
    {
        return $this->getResource('image', $id, $params);
    }

    /**
     * {@inheritdoc}
     */
    public function similar(string $endpoint, int|string $id, array $params = []): array
    {
        return $this->makeRequest(trim($endpoint, '/') . '/' . rawurlencode((string) $id) . '/similar', $params);
    }

    /**
     * {@inheritdoc}
     */
    public function get(string $endpoint, array $params = []): array
    {
        return $this->makeRequest($endpoint, $params);
    }

    /**
     * Get a collection of resources.
     *
     * @param string $resource
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     * @throws ApiRequestException
     */
    private function getCollection(string $resource, array $params = []): array
    {
        $endpoint = $resource;
        $params = array_merge($this->config['default_params'] ?? [], $params);

        return $this->makeRequest($endpoint, $params);
    }

    /**
     * Get a single resource by ID.
     *
     * @param string $resource
     * @param int|string $id
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     * @throws ApiRequestException
     */
    private function getResource(string $resource, int|string $id, array $params = []): array
    {
        $endpoint = "{$resource}/{$id}";

        return $this->makeRequest($endpoint, $params);
    }

    /**
     * Make an API request.
     *
     * @param string $endpoint
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     * @throws ApiRequestException
     */
    private function makeRequest(string $endpoint, array $params = []): array
    {
        // Always include API key
        $params['apikey'] = $this->apiKey;

        // Generate cache key
        $cacheKey = $this->generateCacheKey($endpoint, $params);

        // Check if caching is enabled
        if ($this->config['cache']['enabled'] ?? true) {
            return Cache::remember(
                $cacheKey,
                $this->config['cache']['ttl'] ?? 900,
                fn() => $this->executeRequest($endpoint, $params)
            );
        }

        return $this->executeRequest($endpoint, $params);
    }

    /**
     * Execute the actual HTTP request.
     *
     * @param string $endpoint
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     * @throws ApiRequestException
     */
    private function executeRequest(string $endpoint, array $params): array
    {
        $url = $this->requestUrl($endpoint, $params);

        try {
            $this->logRequest($endpoint, $params, $url);

            $response = $this->http()->get($endpoint, $params);
            
            // Check if response was successful - throw exception if not
            // This ensures exceptions are thrown even with HTTP fakes
            if (! $response->successful()) {
                $this->logError($endpoint, new RequestException($response), $url);

                $exceptionClass = $response->status() === 404 ? RecordNotFoundException::class : ApiRequestException::class;

                throw new $exceptionClass(
                    'HAM API request failed: HTTP request returned status code ' . $response->status(),
                    $response->status(),
                    $response->body(),
                    null,
                    $url
                );
            }

            $data = $response->json();

            if (! is_array($data)) {
                // Section requests (e.g. object/1/title) can return a bare scalar.
                $data = ['value' => $data];
            }

            // The API reports most failures (not found, restricted records,
            // invalid queries, result window exceeded) with HTTP 200 and an
            // {"error": "...", "status": N} body.
            if (isset($data['error']) && ! isset($data['records'])) {
                $status = (int) ($data['status'] ?? 500);
                $message = 'HAM API request failed: ' . (is_string($data['error']) ? $data['error'] : json_encode($data['error']));
                $exceptionClass = $status === 404 ? RecordNotFoundException::class : ApiRequestException::class;

                $this->logError($endpoint, new \RuntimeException($message), $url, $status);

                throw new $exceptionClass($message, $status, $response->body(), null, $url);
            }

            // The API echoes the request (key included) in its paging links.
            if (! $this->exposeApiKey) {
                foreach (['next', 'prev'] as $link) {
                    if (isset($data['info'][$link]) && is_string($data['info'][$link])) {
                        $data['info'][$link] = ApiResponse::withoutApiKey($data['info'][$link]);
                    }
                }
            }

            $this->logResponse($endpoint, $response->status(), $data);

            return $data;
        } catch (ApiRequestException $e) {
            throw $e;
        } catch (RequestException $e) {
            $this->logError($endpoint, $e, $url);

            throw new ApiRequestException(
                'HAM API request failed: ' . $e->getMessage(),
                $e->response->status(),
                $e->response->body(),
                $e,
                $url
            );
        } catch (\Exception $e) {
            $this->logError($endpoint, $e, $url);

            throw new ApiRequestException(
                'Unexpected error during HAM API request: ' . $e->getMessage(),
                0,
                null,
                $e,
                $url
            );
        }
    }

    /**
     * Generate a cache key for the request.
     *
     * @param string $endpoint
     * @param array<string, mixed> $params
     * @return string
     */
    private function generateCacheKey(string $endpoint, array $params): string
    {
        $prefix = $this->config['cache']['prefix'] ?? 'hamapi';
        ksort($params);

        return sprintf(
            '%s:%s:%s',
            $prefix,
            $endpoint,
            md5((string) json_encode($params))
        );
    }

    /**
     * Log the request.
     *
     * @param string $endpoint
     * @param array<string, mixed> $params
     */
    private function logRequest(string $endpoint, array $params, string $url): void
    {
        if (!($this->config['logging']['enabled'] ?? true)) {
            return;
        }

        Log::channel($this->config['logging']['channel'] ?? 'stack')
            ->debug('HAM API Request', [
                'endpoint' => $endpoint,
                'url' => $url,
                'params' => $this->exposeApiKey ? $params : array_diff_key($params, ['apikey' => true]),
            ]);
    }

    /**
     * The full request URL for logs and exceptions; the key is only
     * included when expose_api_key is enabled.
     *
     * @param array<string, mixed> $params
     */
    private function requestUrl(string $endpoint, array $params): string
    {
        if (! $this->exposeApiKey) {
            $params = array_diff_key($params, ['apikey' => true]);
        }

        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return $this->baseUrl . '/' . ltrim($endpoint, '/') . ($query !== '' ? '?' . $query : '');
    }

    /**
     * Log the response.
     *
     * @param string $endpoint
     * @param int $statusCode
     * @param array<string, mixed> $data
     */
    private function logResponse(string $endpoint, int $statusCode, array $data): void
    {
        if (!($this->config['logging']['enabled'] ?? true)) {
            return;
        }

        Log::channel($this->config['logging']['channel'] ?? 'stack')
            ->debug('HAM API Response', [
                'endpoint' => $endpoint,
                'status_code' => $statusCode,
                'records_count' => $data['info']['totalrecords'] ?? count($data),
            ]);
    }

    /**
     * Log an error.
     *
     * @param string $endpoint
     * @param \Exception $exception
     */
    private function logError(string $endpoint, \Exception $exception, ?string $url = null, ?int $status = null): void
    {
        if (!($this->config['logging']['enabled'] ?? true)) {
            return;
        }

        $context = [
            'endpoint' => $endpoint,
            'url' => $url,
            'message' => $exception->getMessage(),
        ];

        if ($exception instanceof RequestException) {
            $status = $exception->response->status();
            $context['response_body'] = $exception->response->body();
        }

        if ($status !== null) {
            $context['status_code'] = $status;
        }

        // A missing record is routine (e.g. a stale link), not an error.
        Log::channel($this->config['logging']['channel'] ?? 'stack')
            ->log($status === 404 ? 'warning' : 'error', 'HAM API Error', $context);
    }
}
