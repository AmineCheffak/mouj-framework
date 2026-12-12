<?php

declare(strict_types=1);

namespace Core\Exception;

/**
 * Represents an HTTP-related error with an associated status code.
 */
class HttpException extends FrameworkException
{
    private int $statusCode;

    /**
     * @param int $statusCode HTTP status code (must be in range 400-599)
     * @param string $message Exception message
     * @param \Throwable|null $previous Previous exception
     * @throws \InvalidArgumentException if status code is not in valid HTTP error range
     */
    public function __construct(
        int $statusCode,
        string $message = '',
        ?\Throwable $previous = null
    ) {
        if ($statusCode < 400 || $statusCode > 599) {
            throw new \InvalidArgumentException(
                'HTTP status code must be in range 400-599, got: ' . $statusCode
            );
        }

        $this->statusCode = $statusCode;

        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * Get the HTTP status code.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}