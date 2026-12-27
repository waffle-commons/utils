<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Waffle\Commons\Utils\Assert;
use Waffle\Commons\Utils\Assert\NetworkAssertionsTrait;
use Waffle\Commons\Utils\Exception\ValidationException;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function inet_pton;

/**
 * M-http-11: the one CIDR parser and matcher, which the proxy-trust resolver and {@see Assert::ipInCidr()} share.
 */
#[CoversClass(Assert::class)]
#[CoversTrait(NetworkAssertionsTrait::class)]
final class AssertCidrTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function validRanges(): iterable
    {
        yield 'v4 range' => ['10.0.0.0/8', '10.0.0.0', 8];
        yield 'v4 bare address' => ['192.0.2.7', '192.0.2.7', 32];
        yield 'v4 match-all' => ['0.0.0.0/0', '0.0.0.0', 0];
        yield 'v4 host /32' => ['192.0.2.7/32', '192.0.2.7', 32];
        yield 'v6 range' => ['fd00::/8', 'fd00::', 8];
        yield 'v6 bare address' => ['::1', '::1', 128];
        yield 'v6 host /128' => ['2001:db8::1/128', '2001:db8::1', 128];
    }

    #[DataProvider('validRanges')]
    public function testParsesARange(string $value, string $address, int $prefix): void
    {
        static::assertSame([inet_pton($address), $prefix], Assert::parseCidr($value));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidRanges(): iterable
    {
        yield 'a host name' => ['proxy.internal'];
        yield 'an empty value' => [''];
        yield 'an empty address' => ['/8'];
        yield 'an empty prefix' => ['10.0.0.0/'];
        yield 'a non-numeric prefix' => ['10.0.0.0/abc'];
        yield 'a signed prefix' => ['10.0.0.0/-1'];
        yield 'a v4 prefix too long' => ['10.0.0.0/33'];
        yield 'a v6 prefix too long' => ['fd00::/129'];
        yield 'a second slash' => ['10.0.0.0/8/8'];
        yield 'an out-of-range octet' => ['999.0.0.0/8'];
    }

    #[DataProvider('invalidRanges')]
    public function testRefusesAnInvalidRange(string $value): void
    {
        $this->expectException(ValidationException::class);

        Assert::parseCidr($value);
    }

    public function testRefusesWithTheGivenMessage(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('custom');

        Assert::parseCidr('10.0.0.0/99', 'custom');
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function containment(): iterable
    {
        yield 'v4 inside /8' => ['10.1.2.3', '10.0.0.0/8', true];
        yield 'v4 outside /8' => ['11.0.0.1', '10.0.0.0/8', false];
        yield 'v4 inside /12 (partial byte)' => ['172.31.255.255', '172.16.0.0/12', true];
        yield 'v4 outside /12 (partial byte)' => ['172.32.0.0', '172.16.0.0/12', false];
        yield 'v4 match-all' => ['8.8.8.8', '0.0.0.0/0', true];
        yield 'v4 bare address, same' => ['192.0.2.7', '192.0.2.7', true];
        yield 'v4 bare address, other' => ['192.0.2.8', '192.0.2.7', false];
        yield 'v6 inside /8' => ['fd12::1', 'fd00::/8', true];
        yield 'v6 outside /8' => ['fe80::1', 'fd00::/8', false];
        yield 'family mismatch' => ['10.0.0.1', '::/0', false];
    }

    #[DataProvider('containment')]
    public function testPackedInCidr(string $address, string $range, bool $expected): void
    {
        [$network, $prefix] = Assert::parseCidr($range);

        static::assertSame($expected, Assert::packedInCidr((string) inet_pton($address), $network, $prefix));
    }

    /**
     * M-foundation-02: the validator and the parser read one notation. What the validator accepts, the parser
     * reads; what it refuses keeps the validator's own message.
     */
    public function testTheValidatorReadsTheNotationTheParserReads(): void
    {
        foreach (['10.0.0.0/0', '10.0.0.0/32', '::/0', '2001:db8::/128', '::ffff:10.0.0.1/96'] as $range) {
            static::assertSame($range, Assert::cidr($range));
            static::assertCount(2, Assert::parseCidr($range));
        }

        foreach ([
            '10.0.0.0',
            '10.0.0.0/',
            '10.0.0.0/33',
            '10.0.0.0/+8',
            '10.0.0.0/8/8',
            '::/129',
            '127.1/8',
        ] as $refused) {
            try {
                Assert::cidr($refused);
                static::fail($refused);
            } catch (ValidationException $exception) {
                static::assertSame('"' . $refused . '" is not valid CIDR notation.', $exception->getMessage());
            }
        }
    }

    public function testPackedInCidrRefusesAPrefixOutsideTheFamily(): void
    {
        $network = (string) inet_pton('10.0.0.0');
        $address = (string) inet_pton('10.0.0.1');

        static::assertFalse(Assert::packedInCidr($address, $network, 33));
        static::assertFalse(Assert::packedInCidr($address, $network, -1));
    }
}
