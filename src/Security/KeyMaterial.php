<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Security;

use function array_key_exists;
use function array_unique;
use function base64_decode;
use function base64_encode;
use function count;
use function hex2bin;
use function preg_match;
use function sprintf;
use function str_contains;
use function str_split;
use function strlen;
use function strtolower;
use function strtr;
use function substr;

/**
 * The one rule for a configured secret (an HMAC or signing key): how much key material it carries.
 *
 * {@see self::decode()} reads the key's bytes: a key written entirely in hex (even length) is decoded first, then
 * one in strict canonical base64 or base64url (length a multiple of 4, valid padding, zero trailing bits); any other
 * key counts as its raw bytes. {@see self::isStrong()} then requires at least `$minBytes` bytes of that material,
 * at least {@see self::MIN_DISTINCT_BYTES} distinct bytes, no repeated {@see self::REPEAT_WINDOW}-byte sequence, and
 * no {@see self::PLACEHOLDER_MARKER} in any case, in the key as written or in its decoded material.
 *
 * `random_bytes(32)`, its hex and its base64 all pass; 32 hex characters (16 bytes) do not. It is a shape rule, not
 * an entropy measure: it refuses the common weak shapes, it cannot prove a key was drawn at random.
 */
final readonly class KeyMaterial
{
    /** The fewest bytes of key material a secret may carry by default (256 bits). */
    public const int MIN_BYTES = 32;

    /** The fewest distinct bytes the key material may hold. */
    public const int MIN_DISTINCT_BYTES = 10;

    /** The length of a byte sequence that may not appear twice. */
    public const int REPEAT_WINDOW = 8;

    /** The example-value marker refused in any case. */
    public const string PLACEHOLDER_MARKER = 'changeme';

    private const string HEX_PATTERN = '/^(?:[0-9a-fA-F]{2})+$/D';

    private const string BASE64_PATTERN = '/^[A-Za-z0-9+\/]+={0,2}$/D';

    private const string BASE64URL_PATTERN = '/^[A-Za-z0-9_-]+={0,2}$/D';

    /** The bytes the key encodes: hex, then strict canonical base64 or base64url, else the key itself. */
    public static function decode(#[\SensitiveParameter] string $key): string
    {
        if (preg_match(self::HEX_PATTERN, $key) === 1) {
            return (string) hex2bin($key);
        }

        if ((strlen($key) % 4) !== 0) {
            return $key;
        }

        $standard = self::standardBase64($key);
        if ($standard === null) {
            return $key;
        }

        $decoded = base64_decode($standard, strict: true);

        // Canonical encodings only: unused trailing bits must be zero.
        return $decoded !== false && base64_encode($decoded) === $standard ? $decoded : $key;
    }

    /** True when the key carries at least `$minBytes` bytes of key material under the rule above. */
    public static function isStrong(#[\SensitiveParameter] string $key, int $minBytes = self::MIN_BYTES): bool
    {
        $material = self::decode($key);

        return (
            strlen($material) >= $minBytes
            && count(array_unique(str_split($material))) >= self::MIN_DISTINCT_BYTES
            && !str_contains(strtolower($key), self::PLACEHOLDER_MARKER)
            && !str_contains(strtolower($material), self::PLACEHOLDER_MARKER)
            && !self::repeatsASequence($material)
        );
    }

    /**
     * The rule as an error message states it, after "weaker than": `32 bytes of key material (a hex or base64 key
     * is decoded first), with at least 10 distinct bytes, no repeated 8-byte sequence and no "changeme" placeholder`.
     * It never names the key.
     */
    public static function rule(int $minBytes = self::MIN_BYTES): string
    {
        return sprintf(
            '%d bytes of key material (a hex or base64 key is decoded first), with at least %d distinct bytes, '
            . 'no repeated %d-byte sequence and no "%s" placeholder',
            $minBytes,
            self::MIN_DISTINCT_BYTES,
            self::REPEAT_WINDOW,
            self::PLACEHOLDER_MARKER,
        );
    }

    /** The key in the standard base64 alphabet, or null when it is neither base64 nor base64url. */
    private static function standardBase64(#[\SensitiveParameter] string $key): ?string
    {
        if (preg_match(self::BASE64_PATTERN, $key) === 1) {
            return $key;
        }

        if (preg_match(self::BASE64URL_PATTERN, $key) === 1) {
            return strtr($key, '-_', '+/');
        }

        return null;
    }

    /** True when a sequence of {@see self::REPEAT_WINDOW} bytes appears twice (overlaps included). */
    private static function repeatsASequence(#[\SensitiveParameter] string $material): bool
    {
        $seen = [];
        $last = strlen($material) - self::REPEAT_WINDOW;
        for ($offset = 0; $offset <= $last; $offset++) {
            $window = substr($material, $offset, self::REPEAT_WINDOW);
            if (array_key_exists($window, $seen)) {
                return true;
            }

            $seen[$window] = true;
        }

        return false;
    }
}
