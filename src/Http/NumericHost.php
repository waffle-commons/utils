<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Http;

use function filter_var;
use function preg_match;
use function str_contains;

use const FILTER_FLAG_IPV4;
use const FILTER_VALIDATE_IP;

/**
 * The one rule for a host that ends in a number, shared by the URI value, the server-request mapper and the
 * outbound HTTP client.
 *
 * An HTTP client takes such a host for an IPv4 address, in every form `inet_aton()` reads: `127.1`,
 * `2130706433` and `0x7f.1` all reach 127.0.0.1, which a check on the host's text does not see. So the plain
 * dotted quad is the only address, and any other host that ends in a number is a shorthand to refuse.
 */
final readonly class NumericHost
{
    /** A last label of digits, or of `0x` and hexadecimal digits, before an optional final dot. */
    private const string LAST_LABEL = '~(?:^|\.)(?:0x[0-9a-f]*|[0-9]+)\.?$~Di';

    /** True for a host that ends in a number without being a dotted-quad IPv4 address; an IPv6 address is not one. */
    public static function isShorthand(string $host): bool
    {
        return (
            !str_contains($host, ':')
            && preg_match(self::LAST_LABEL, $host) === 1
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
        );
    }
}
