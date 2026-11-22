<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Http;

use function array_filter;
use function array_map;
use function explode;
use function implode;
use function mb_strcut;
use function str_contains;
use function strlen;

/**
 * What a log line records of a request (S-A01-01): its path, and its query's parameter names with each value
 * replaced by `…`. Never the user-info and never a value, which may carry a token, a password reset code or a
 * session id; bounded, so an oversized target cannot flood a log. It takes the parts as strings, so a component
 * logs a request without the URI's own string form (`(string) $uri`), which prints the user-info.
 */
final readonly class LoggedRequestTarget
{
    /** The longest target a log line records, in bytes, the trailing `…` included. */
    public const int MAX_LENGTH = 512;

    private const string REDACTED = '…';

    public static function of(string $path, string $query): string
    {
        $names = array_map(
            static fn(string $pair): string => str_contains($pair, '=')
                ? explode('=', $pair, 2)[0] . '=' . self::REDACTED
                : $pair,
            array_filter(explode('&', $query), static fn(string $pair): bool => $pair !== ''),
        );
        $target = ($path === '' ? '/' : $path) . ($names === [] ? '' : '?' . implode('&', $names));

        return strlen($target) <= self::MAX_LENGTH
            ? $target
            : mb_strcut($target, 0, self::MAX_LENGTH - strlen(self::REDACTED)) . self::REDACTED;
    }
}
