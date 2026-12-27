<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Codec;

use function base64_decode;
use function base64_encode;
use function rtrim;
use function str_repeat;
use function strlen;
use function strtr;

/**
 * Unpadded base64url codec (RFC 4648 §5), the one copy shared by the security paths that put bytes in a token,
 * a cookie or a signed wire format (CSRF tokens, anonymous session ids, JWT, assertions, PKCE, WebAuthn).
 * Pure functions, no state.
 */
final readonly class Base64Url
{
    /** The bytes in unpadded base64url. */
    public static function encode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    /**
     * The bytes an unpadded base64url value encodes, or null on anything encode() would not have written: a
     * character outside the alphabet, padding, whitespace, unused trailing bits that are not zero. One value has
     * one spelling, so a token compared, cached or revoked as a string is the token that was signed.
     */
    public static function decode(string $value): ?string
    {
        $padded = strtr($value, '-_', '+/');
        $padded .= str_repeat('=', (4 - (strlen($padded) % 4)) % 4);

        $decoded = base64_decode($padded, strict: true);

        // Strict mode alone still takes `+`, `/`, padding, runs of whitespace and any unused bits.
        return $decoded !== false && self::encode($decoded) === $value ? $decoded : null;
    }
}
