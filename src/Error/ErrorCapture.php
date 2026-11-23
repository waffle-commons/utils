<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\Error;

use Closure;

use function restore_error_handler;
use function set_error_handler;

use const E_NOTICE;
use const E_USER_NOTICE;
use const E_USER_WARNING;
use const E_WARNING;

/**
 * Runs a call with its PHP warnings and notices kept quiet, without the forbidden `@` operator, and hands back
 * what it returned together with the last one it raised.
 *
 * A native call such as `mkdir()` or `dns_get_record()` reports a failure twice: its return value and an
 * `E_WARNING`. The scoped handler keeps only the warning and notice family quiet ({@see self::CAPTURED}): a
 * deprecation or any other level is passed on to the previous handler (else PHP's own), so it is never silently eaten. The handler is restored
 * even when the call throws. The return value decides, and the captured error lets the caller tell "false because
 * of a warning" from "false as a result", or say why in its own error. An exception the call throws is not caught.
 *
 * Stateless: the capture lives in the call's own frame; nothing survives it.
 */
final readonly class ErrorCapture
{
    /** The levels kept quiet: the warning and notice family, PHP's and `trigger_error()`'s. */
    public const int CAPTURED = E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE;

    /**
     * @template T
     *
     * @param Closure(): T $call
     *
     * @return array{0: T, 1: ?CapturedError} What the call returned, and the last warning or notice it raised (null when none).
     */
    public static function run(Closure $call): array
    {
        $last = null;
        // Take the current handler, to pass on what is not ours, then install ours; both are popped below.
        $previous = set_error_handler(null);
        set_error_handler(static function (int $severity, string $message, string $file, int $line) use (
            &$last,
            $previous,
        ): bool {
            if (($severity & self::CAPTURED) === 0) {
                // Not ours to keep quiet: the previous handler (else PHP's own) deals with it as it would have.
                return $previous !== null && $previous($severity, $message, $file, $line) !== false;
            }
            $last = new CapturedError($severity, $message);

            return true;
        });

        try {
            $value = $call();
        } finally {
            restore_error_handler();
            restore_error_handler();
        }

        return [$value, $last];
    }
}
