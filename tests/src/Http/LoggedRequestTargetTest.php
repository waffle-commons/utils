<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Waffle\Commons\Utils\Http\LoggedRequestTarget;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function str_repeat;
use function strlen;

/**
 * S-A01-01: what a log line records of a request: its path and its query's names, never a value, never user-info.
 */
#[CoversClass(LoggedRequestTarget::class)]
final class LoggedRequestTargetTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function targets(): iterable
    {
        yield 'a path alone' => ['/orders/7', '', '/orders/7'];
        yield 'query values redacted' => ['/login', 'token=abc&next=/home', '/login?token=…&next=…'];
        yield 'a name without a value' => ['/x', 'debug&a=1', '/x?debug&a=…'];
        yield 'an empty path' => ['', 'a=1', '/?a=…'];
        yield 'empty pairs dropped' => ['/x', '&&a=1&', '/x?a=…'];
    }

    #[DataProvider('targets')]
    public function testKeepsThePathAndTheQueryNamesOnly(string $path, string $query, string $logged): void
    {
        static::assertSame($logged, LoggedRequestTarget::of($path, $query));
    }

    public function testIsBounded(): void
    {
        $logged = LoggedRequestTarget::of('/' . str_repeat('a', 5000), str_repeat('k=v&', 2000));

        static::assertLessThanOrEqual(LoggedRequestTarget::MAX_LENGTH, strlen($logged));
        static::assertStringEndsWith('…', $logged);
    }
}
