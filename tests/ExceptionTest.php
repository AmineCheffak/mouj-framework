<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use Core\Exception\FrameworkException;
use Core\Exception\HttpException;
use Core\Exception\NotFoundHttpException;

class ExceptionTest extends TestCase
{
    public function testFrameworkExceptionInheritance(): void
    {
        $exception = new FrameworkException('Test message');

        $this->assertInstanceOf(\RuntimeException::class, $exception);
        $this->assertInstanceOf(FrameworkException::class, $exception);
        $this->assertEquals('Test message', $exception->getMessage());
    }

    public function testHttpExceptionInheritance(): void
    {
        $exception = new HttpException(400, 'Bad Request');

        $this->assertInstanceOf(FrameworkException::class, $exception);
        $this->assertInstanceOf(HttpException::class, $exception);
        $this->assertInstanceOf(\RuntimeException::class, $exception);
    }

    public function testHttpExceptionStatusCodeStorage(): void
    {
        $exception = new HttpException(404, 'Not Found');

        $this->assertEquals(404, $exception->getStatusCode());
        $this->assertEquals(404, $exception->getCode());
    }

    public function testHttpExceptionValidStatusCodes(): void
    {
        // Test boundary values and common HTTP error codes
        $validCodes = [400, 401, 403, 404, 422, 500, 502, 503, 599];

        foreach ($validCodes as $code) {
            $exception = new HttpException($code, 'Test');
            $this->assertEquals($code, $exception->getStatusCode());
        }
    }

    public function testHttpExceptionRejectsInvalidStatusCodeBelowRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('HTTP status code must be in range 400-599');

        new HttpException(399, 'Invalid');
    }

    public function testHttpExceptionRejectsInvalidStatusCodeAboveRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('HTTP status code must be in range 400-599');

        new HttpException(600, 'Invalid');
    }

    public function testHttpExceptionRejectsInvalidStatusCodeFarBelow(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new HttpException(200, 'Invalid');
    }

    public function testHttpExceptionRejectsInvalidStatusCodeFarAbove(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new HttpException(1000, 'Invalid');
    }

    public function testNotFoundHttpExceptionDefaultStatusCode(): void
    {
        $exception = new NotFoundHttpException();

        $this->assertEquals(404, $exception->getStatusCode());
        $this->assertEquals(404, $exception->getCode());
    }

    public function testNotFoundHttpExceptionDefaultMessage(): void
    {
        $exception = new NotFoundHttpException();

        $this->assertEquals('Not Found', $exception->getMessage());
    }

    public function testNotFoundHttpExceptionCustomMessage(): void
    {
        $exception = new NotFoundHttpException('Custom not found message');

        $this->assertEquals('Custom not found message', $exception->getMessage());
        $this->assertEquals(404, $exception->getStatusCode());
    }

    public function testNotFoundHttpExceptionInheritance(): void
    {
        $exception = new NotFoundHttpException('Test');

        $this->assertInstanceOf(HttpException::class, $exception);
        $this->assertInstanceOf(FrameworkException::class, $exception);
        $this->assertInstanceOf(\RuntimeException::class, $exception);
    }

    public function testPreviousExceptionPropagationInHttpException(): void
    {
        $previous = new \Exception('Previous error');
        $exception = new HttpException(500, 'Server error', $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testPreviousExceptionPropagationInNotFoundHttpException(): void
    {
        $previous = new \RuntimeException('Previous error');
        $exception = new NotFoundHttpException('Not found', $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testPreviousExceptionPropagationInFrameworkException(): void
    {
        $previous = new \LogicException('Previous error');
        $exception = new FrameworkException('Framework error', 0, $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testHttpExceptionWithEmptyMessage(): void
    {
        $exception = new HttpException(404);

        $this->assertEquals('', $exception->getMessage());
        $this->assertEquals(404, $exception->getStatusCode());
    }

    public function testFrameworkExceptionWithCodeAndPrevious(): void
    {
        $previous = new \Exception('Previous');
        $exception = new FrameworkException('Message', 123, $previous);

        $this->assertEquals('Message', $exception->getMessage());
        $this->assertEquals(123, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }
}