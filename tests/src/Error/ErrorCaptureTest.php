<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Error;

use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Waffle\Commons\Utils\Error\CapturedError;
use Waffle\Commons\Utils\Error\ErrorCapture;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function restore_error_handler;
use function set_error_handler;
use function trigger_error;

use const E_NOTICE;
use const E_USER_DEPRECATED;
use const E_USER_NOTICE;
use const E_USER_WARNING;
use const E_WARNING;

/**
 * M-http-17: the one scoped error handler that keeps a call's warnings quiet.
 */
#[CoversClass(ErrorCapture::class)]
#[CoversClass(CapturedError::class)]
final class ErrorCaptureTest extends TestCase
{
    public function testReturnsTheValueAndNoErrorForAQuietCall(): void
    {
        [$value, $error] = ErrorCapture::run(static fn(): int => 42);

        static::assertSame(42, $value);
        static::assertNull($error);
    }

    public function testCapturesTheLastErrorAndReturnsTheValue(): void
    {
        [$value, $error] = ErrorCapture::run(static function (): bool {
            trigger_error('first', E_USER_NOTICE);
            trigger_error('second', E_USER_WARNING);

            return false;
        });

        static::assertFalse($value);
        static::assertInstanceOf(CapturedError::class, $error);
        static::assertSame(E_USER_WARNING, $error->severity);
        static::assertSame('second', $error->message);
    }

    public function testLeavesADeprecationToThePreviousHandler(): void
    {
        $seen = [];
        set_error_handler(static function (int $severity, string $message) use (&$seen): bool {
            $seen[] = [$severity, $message];

            return true;
        });

        try {
            [$value, $error] = ErrorCapture::run(static function (): bool {
                trigger_error('outdated', E_USER_DEPRECATED);

                return true;
            });
        } finally {
            restore_error_handler();
        }

        static::assertTrue($value);
        static::assertNull($error);
        static::assertSame([[E_USER_DEPRECATED, 'outdated']], $seen);
    }

    public function testCapturesOnlyTheWarningAndNoticeFamily(): void
    {
        static::assertSame(E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE, ErrorCapture::CAPTURED);
    }

    public function testRestoresThePreviousHandlerAfterTheCall(): void
    {
        $handler = static fn(): bool => true;
        set_error_handler($handler);

        try {
            ErrorCapture::run(static fn(): bool => true);

            static::assertSame($handler, set_error_handler(static fn(): bool => true));
            restore_error_handler();
        } finally {
            restore_error_handler();
        }
    }

    public function testRestoresThePreviousHandlerWhenTheCallThrows(): void
    {
        $handler = static fn(): bool => true;
        set_error_handler($handler);

        try {
            try {
                ErrorCapture::run(static function (): never {
                    throw new RuntimeException('boom');
                });
                static::fail('The exception must propagate.');
            } catch (RuntimeException $exception) {
                static::assertSame('boom', $exception->getMessage());
            }

            static::assertSame($handler, set_error_handler(static fn(): bool => true));
            restore_error_handler();
        } finally {
            restore_error_handler();
        }
    }
}
