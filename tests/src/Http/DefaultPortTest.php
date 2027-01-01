<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Waffle\Commons\Utils\Http\DefaultPort;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

/**
 * M-http-20: the one scheme-to-default-port table.
 */
#[CoversClass(DefaultPort::class)]
final class DefaultPortTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ?int}>
     */
    public static function schemes(): iterable
    {
        yield 'http' => ['http', 80];
        yield 'https' => ['https', 443];
        yield 'upper-case https' => ['HTTPS', 443];
        yield 'ftp' => ['ftp', 21];
        yield 'ldap' => ['ldap', 389];
        yield 'an unknown scheme' => ['ws', null];
        yield 'no scheme' => ['', null];
    }

    #[DataProvider('schemes')]
    public function testOfReadsTheFullTable(string $scheme, ?int $expected): void
    {
        static::assertSame($expected, DefaultPort::of($scheme));
    }

    /**
     * @return iterable<string, array{string, ?int}>
     */
    public static function webSchemes(): iterable
    {
        yield 'http' => ['http', 80];
        yield 'https' => ['https', 443];
        yield 'mixed-case http' => ['HtTp', 80];
        yield 'ftp is not a web scheme' => ['ftp', null];
        yield 'no scheme' => ['', null];
    }

    #[DataProvider('webSchemes')]
    public function testWebReadsOnlyHttpAndHttps(string $scheme, ?int $expected): void
    {
        static::assertSame($expected, DefaultPort::web($scheme));
    }

    public function testIsDefault(): void
    {
        static::assertTrue(DefaultPort::isDefault('https', 443));
        static::assertTrue(DefaultPort::isDefault('http', 80));
        static::assertTrue(DefaultPort::isDefault('ftp', 21));
        static::assertFalse(DefaultPort::isDefault('https', 80));
        static::assertFalse(DefaultPort::isDefault('http', 8080));
        static::assertFalse(DefaultPort::isDefault('ws', 80));
    }
}
