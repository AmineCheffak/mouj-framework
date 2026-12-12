<?php

declare(strict_types=1);

namespace Core\Exception;

/**
 * Represents an HTTP 404 Not Found error.
 */
class NotFoundHttpException extends HttpException
{
    /**
     * @param string $message Custom message (defaults to "Not Found")
     * @param \Throwable|null $previous Previous exception
     */
    public function __construct(
        string $message = 'Not Found',
        ?\Throwable $previous = null
    ) {
        parent::__construct(404, $message, $previous);
    }
}