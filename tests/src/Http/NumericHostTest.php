<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Waffle\Commons\Utils\Http\NumericHost;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

#[CoversClass(NumericHost::class)]
final class NumericHostTest extends TestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function hosts(): iterable
    {
        yield 'two parts' => ['127.1', true];
        yield 'one integer' => ['2130706433', true];
        yield 'one octal number' => ['017700000001', true];
        yield 'an octal part' => ['0177.0.0.1', true];
        yield 'a hexadecimal part' => ['0x7f.0.0.1', true];
        yield 'one hexadecimal number' => ['0x7f000001', true];
        yield 'an uppercase prefix' => ['0X7F.1', true];
        yield 'a bare prefix' => ['a.0x', true];
        yield 'a dotted quad with a final dot' => ['127.0.0.1.', true];
        yield 'a part out of range' => ['127.0.0.256', true];
        yield 'five parts' => ['1.2.3.4.5', true];
        yield 'a name whose last label is a number' => ['example.123', true];

        yield 'a dotted quad' => ['127.0.0.1', false];
        yield 'a name' => ['example.com', false];
        yield 'a name that starts with a number' => ['1.example.com', false];
        yield 'a label that only looks hexadecimal' => ['0x7f.example', false];
        yield 'a last label that is not all digits' => ['node-1', false];
        yield 'an IPv6 address' => ['::ffff:127.0.0.1', false];
        yield 'an IPv6 literal' => ['[::1]', false];
        yield 'no host' => ['', false];
    }

    #[DataProvider('hosts')]
    public function testOnlyTheDottedQuadIsAnAddress(string $host, bool $shorthand): void
    {
        static::assertSame($shorthand, NumericHost::isShorthand($host));
    }
}
