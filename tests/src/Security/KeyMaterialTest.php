<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Security;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Waffle\Commons\Utils\Security\KeyMaterial;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function base64_encode;
use function bin2hex;
use function random_bytes;
use function rtrim;
use function str_repeat;
use function strtoupper;
use function strtr;

/**
 * S-A04-07: the shared rule for a configured secret's key material.
 */
#[CoversClass(KeyMaterial::class)]
final class KeyMaterialTest extends TestCase
{
    /** Draws per key encoding: a false refusal of a strong key must not hide in a lucky draw. */
    private const int DRAWS = 1000;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function encodings(): iterable
    {
        yield 'hex' => ['776166666c65', 'waffle'];
        yield 'upper-case hex' => ['776166666C65', 'waffle'];
        yield 'base64' => [base64_encode("\xfb\xff\xfe"), "\xfb\xff\xfe"];
        yield 'base64url' => ['-__-', "\xfb\xff\xfe"];
        yield 'padded base64' => ['d2FmZmxlIQ==', 'waffle!'];
        yield 'odd-length hex is raw' => ['abc', 'abc'];
        yield 'a non-multiple of 4 is raw' => ['waffle', 'waffle'];
        yield 'outside both alphabets is raw' => ['waf.', 'waf.'];
        yield 'non-canonical base64 is raw' => ['d2FmZmxlIR==', 'd2FmZmxlIR=='];
        yield 'both base64 alphabets at once is raw' => ['ab+_', 'ab+_'];
        yield 'misplaced padding is raw' => ['a=bc', 'a=bc'];
        yield 'hex with a trailing newline is raw' => ["abcd\n", "abcd\n"];
    }

    #[DataProvider('encodings')]
    public function testDecodesHexThenCanonicalBase64ElseTakesTheRawBytes(string $key, string $material): void
    {
        static::assertSame($material, KeyMaterial::decode($key));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function weakKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'shorter than 32 bytes' => ['only-sixteen-by.'];
        yield '32 times the same byte' => [str_repeat('a', 32)];
        yield '32 hex characters (16 bytes)' => ['0123456789abcdef0123456789abcdef'];
        yield '32 random hex characters (16 bytes)' => ['9f86d081884c7d659a2feaa0c55ad015'];
        yield 'the repeated placeholder' => ['ChangeMeInProduction-ChangeMeInProduction'];
        yield 'a placeholder in any case' => ['waffle.static.key-test.0123456789.CHANGEME'];
        yield 'a placeholder after strong material' => [bin2hex(random_bytes(32)) . 'changeme'];
        yield 'a placeholder inside hex' => [bin2hex('changeme-production-secret-key-2026!!')];
        yield 'an upper-case placeholder inside hex' => [bin2hex('CHANGEME-production-secret-key-2026!!')];
        yield 'a placeholder inside base64' => [base64_encode('changeme-production-secret-key-2026!!')];
        yield 'base64 of 24 bytes' => [base64_encode(random_bytes(24))];
        yield 'base64url of 24 bytes' => [strtr(base64_encode(random_bytes(24)), '+/', '-_')];
        yield 'a 32-character alphanumeric passphrase (base64 of 24 bytes)' => ['abcdefghijklmnopqrstuvwxyz012345'];
        yield 'fewer than 10 distinct bytes' => ['abcdefghihgfedcbaabcdefghihgfedcbaa'];
        yield 'an 8-byte sequence repeated' => ['waffle.k-0123456789.waffle.k-ABCDEFGHIJ.'];
        yield 'hex of a repeated 8-byte block' => [str_repeat(bin2hex('0123456789'), 2) . bin2hex('01234567890123')];
    }

    #[DataProvider('weakKeys')]
    public function testRefusesAKeyWithoutEnoughKeyMaterial(string $key): void
    {
        static::assertFalse(KeyMaterial::isStrong($key));
    }

    public function testTheFloorIsConfigurable(): void
    {
        static::assertTrue(KeyMaterial::isStrong(bin2hex(random_bytes(64)), 64));
        static::assertFalse(KeyMaterial::isStrong(bin2hex(random_bytes(32)), 64));
        static::assertTrue(KeyMaterial::isStrong('waffle.k-0123456789', 16));
    }

    public function testAcceptsARawKeyOutsideBothAlphabets(): void
    {
        static::assertTrue(KeyMaterial::isStrong('waffle.static.key-test.0123456789.abcdefghij'));
    }

    public function testTheRuleStatesEveryCondition(): void
    {
        static::assertSame(
            '32 bytes of key material (a hex or base64 key is decoded first), with at least 10 distinct bytes, '
            . 'no repeated 8-byte sequence and no "changeme" placeholder',
            KeyMaterial::rule(),
        );
        static::assertStringStartsWith('64 bytes of key material', KeyMaterial::rule(64));
    }

    /**
     * @return iterable<string, array{Closure(): string}>
     */
    public static function strongKeyEncodings(): iterable
    {
        yield 'raw random_bytes(32)' => [static fn(): string => random_bytes(32)];
        yield 'bin2hex(random_bytes(32))' => [static fn(): string => bin2hex(random_bytes(32))];
        yield 'upper-case hex of 32 bytes' => [static fn(): string => strtoupper(bin2hex(random_bytes(32)))];
        yield 'base64_encode(random_bytes(32))' => [static fn(): string => base64_encode(random_bytes(32))];
        yield 'padded base64url of 32 bytes' => [
            static fn(): string => strtr(base64_encode(random_bytes(32)), '+/', '-_'),
        ];
        yield 'unpadded base64url of 32 bytes' => [
            static fn(): string => rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='),
        ];
    }

    /**
     * @param Closure(): string $draw
     */
    #[DataProvider('strongKeyEncodings')]
    public function testAcceptsAStrongKeyInEveryEncoding(Closure $draw): void
    {
        for ($i = 0; $i < self::DRAWS; $i++) {
            static::assertTrue(KeyMaterial::isStrong($draw()));
        }
    }
}
