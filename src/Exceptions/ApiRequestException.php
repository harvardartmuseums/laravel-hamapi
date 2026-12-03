<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Exceptions;

class ApiRequestException extends HamApiException
{
    private int $statusCode;

    private ?string $responseBody;

    private ?string $requestUrl;

    /**
     * Create a new exception instance.
     */
    public function __construct(
        string $message,
        int $statusCode,
        ?string $responseBody = null,
        ?\Throwable $previous = null,
        ?string $requestUrl = null,
    ) {
        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
        $this->requestUrl = $requestUrl;

        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * Get the HTTP status code.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get the response body.
     */
    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }

    /**
     * The URL that was requested. Contains the API key only when
     * `hamapi.expose_api_key` is enabled (by default: local environment).
     */
    public function getRequestUrl(): ?string
    {
        return $this->requestUrl;
    }
}
