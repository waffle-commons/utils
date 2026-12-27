<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\Codec;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Waffle\Commons\Utils\Codec\Base64Url;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function random_bytes;

/**
 * M-security-05: the one base64url codec the security paths share.
 */
#[CoversClass(Base64Url::class)]
final class Base64UrlTest extends TestCase
{
    public function testRoundTripsArbitraryBinary(): void
    {
        for ($length = 1; $length <= 64; $length++) {
            $binary = random_bytes($length);
            $encoded = Base64Url::encode($binary);

            static::assertMatchesRegularExpression('/^[A-Za-z0-9_\-]*$/D', $encoded);
            static::assertSame($binary, Base64Url::decode($encoded));
        }
    }

    public function testEncodesWithoutPaddingAndUrlSafeAlphabet(): void
    {
        // 0xfb 0xff encodes to "+/8=" in standard base64.
        static::assertSame('-_8', Base64Url::encode("\xfb\xff"));
        static::assertSame('', Base64Url::encode(''));
    }

    public function testDecodesTheOneSpellingEncodeWrites(): void
    {
        static::assertSame('a', Base64Url::decode('YQ'));
        static::assertSame('ab', Base64Url::decode('YWI'));
        static::assertSame("\xfb\xff", Base64Url::decode('-_8'));
        static::assertSame('', Base64Url::decode(''));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformed(): iterable
    {
        yield 'foreign characters' => ['not valid base64url!!'];
        yield 'a percent sign' => ['YW%j'];
        yield 'a lone trailing character' => ['YWJjZ'];
        yield 'too much padding' => ['YQ==='];
    }

    /**
     * S-A04-02: each of these decodes to the bytes of a value encode() writes another way.
     *
     * @return iterable<string, array{string}>
     */
    public static function otherSpellings(): iterable
    {
        yield 'padding, for YQ' => ['YQ=='];
        yield 'the plus of plain base64, for -_8' => ['+_8'];
        yield 'the slash of plain base64, for -_8' => ['-/8'];
        yield 'a trailing line break, for YWJj' => ["YWJj\n"];
        yield 'four spaces, which strict mode skips, for YWJj' => ['YWJj    '];
        yield 'unused bits set after one byte, for YQ' => ['YR'];
        yield 'unused bits set after two bytes, for YWI' => ['YWJ'];
    }

    #[DataProvider('otherSpellings')]
    public function testDecodeRejectsEveryOtherSpellingOfAValue(string $value): void
    {
        static::assertNull(Base64Url::decode($value));
    }

    #[DataProvider('malformed')]
    public function testDecodeRejectsMalformedInputStrictly(string $value): void
    {
        static::assertNull(Base64Url::decode($value));
    }
}
