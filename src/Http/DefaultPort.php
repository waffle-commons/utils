<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Http;

use function strtolower;

/**
 * The one table of a URI scheme's default port, shared by the URI value, the server-request mapper, the
 * outbound HTTP client, CORS origins and the credentials allow-list.
 *
 * {@see self::of()} reads the full table (the schemes a PSR-7 URI omits the port for); {@see self::web()} reads
 * only `http` and `https`, the two schemes an HTTP client or server speaks. Schemes compare case-insensitively.
 */
final readonly class DefaultPort
{
    public const int HTTP = 80;

    public const int HTTPS = 443;

    /** @var array<string, int> The default port of each scheme a URI omits it for. */
    public const array BY_SCHEME = [
        'http' => self::HTTP,
        'https' => self::HTTPS,
        'ftp' => 21,
        'gopher' => 70,
        'nntp' => 119,
        'news' => 119,
        'telnet' => 23,
        'tn3270' => 23,
        'imap' => 143,
        'pop' => 110,
        'ldap' => 389,
    ];

    /** The scheme's default port from {@see self::BY_SCHEME}, or null for a scheme the table does not hold. */
    public static function of(string $scheme): ?int
    {
        return self::BY_SCHEME[strtolower($scheme)] ?? null;
    }

    /** True when `$port` is the scheme's default port in {@see self::BY_SCHEME}. */
    public static function isDefault(string $scheme, int $port): bool
    {
        return self::of($scheme) === $port;
    }

    /** 80 for `http`, 443 for `https`, null for any other scheme. */
    public static function web(string $scheme): ?int
    {
        return match (strtolower($scheme)) {
            'http' => self::HTTP,
            'https' => self::HTTPS,
            default => null,
        };
    }
}
