<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Exception;

use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Waffle\Commons\Utils\Exception\ValidationException;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

/** The framework's one validation failure: code 422, an optional field and, since 0.1.0-beta8, its cause (D-101). */
#[CoversClass(ValidationException::class)]
final class ValidationExceptionTest extends TestCase
{
    public function testKeepsTheCauseItIsGiven(): void
    {
        $cause = new RuntimeException('not a date');

        $exception = new ValidationException('"birthday" is not a date.', 'birthday', $cause);

        static::assertSame($cause, $exception->getPrevious());
        static::assertSame('birthday', $exception->getField());
        static::assertSame(422, $exception->getCode());
    }

    public function testHasNoCauseByDefault(): void
    {
        $exception = new ValidationException('Invalid.');

        static::assertNull($exception->getPrevious());
        static::assertNull($exception->getField());
    }
}
