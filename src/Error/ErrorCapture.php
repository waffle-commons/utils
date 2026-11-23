<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Error;

use Closure;

use function restore_error_handler;
use function set_error_handler;

/**
 * Runs a call with its PHP errors kept quiet, without the forbidden `@` operator, and hands back what it
 * returned together with the last error it raised.
 *
 * A native call such as `mkdir()` or `dns_get_record()` reports a failure twice: its return value and an
 * `E_WARNING`. The scoped handler swallows every error the call raises (the handler is restored even when the
 * call throws), so the return value decides, and the captured error lets the caller tell "false because of a
 * warning" from "false as a result". An exception the call throws is not caught.
 *
 * Stateless: the capture lives in the call's own frame; nothing survives it.
 */
final readonly class ErrorCapture
{
    /**
     * @template T
     *
     * @param Closure(): T $call
     *
     * @return array{0: T, 1: ?CapturedError} What the call returned, and the last error it raised (null when none).
     */
    public static function run(Closure $call): array
    {
        $last = null;
        set_error_handler(static function (int $severity, string $message) use (&$last): bool {
            $last = new CapturedError($severity, $message);

            return true;
        });

        try {
            $value = $call();
        } finally {
            restore_error_handler();
        }

        return [$value, $last];
    }
}
