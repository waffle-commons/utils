<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\File;

use Closure;

use function bin2hex;
use function chmod;
use function file_put_contents;
use function is_file;
use function random_bytes;
use function rename;
use function restore_error_handler;
use function set_error_handler;
use function unlink;

/**
 * Writes a file whole or not at all: the contents go to a temporary file next to the target, which is renamed over
 * it, so a reader never sees half a file (M-api-async-10, the one copy of a primitive that had drifted six ways).
 *
 * The temporary name has an unpredictable suffix (DX-01), the temporary file is removed on every failure, and a
 * mode is applied before the file appears. `$verify` can refuse the temporary file (a lint, a checksum) before it
 * replaces the target. PHP's warnings stay quiet, without `@`: a failure is the returned `false`.
 */
final readonly class AtomicFile
{
    /**
     * @param int|null                    $mode   The permissions to give the file, or null for the umask's.
     * @param bool                        $lock   Whether to take an exclusive lock while writing the temporary file.
     * @param (Closure(string): bool)|null $verify Given the temporary path; false (or an exception, rethrown) refuses the write.
     *
     * @throws \Random\RandomException When the platform CSPRNG is unavailable.
     */
    public static function write(
        string $path,
        string $contents,
        ?int $mode = null,
        bool $lock = false,
        ?Closure $verify = null,
    ): bool {
        $temporary = $path . '.' . bin2hex(random_bytes(16)) . '.tmp';

        $written = false;
        try {
            $written =
                self::quietly(
                    static fn(): bool => file_put_contents($temporary, $contents, $lock ? LOCK_EX : 0) !== false,
                )
                && ($mode === null || self::quietly(static fn(): bool => chmod($temporary, $mode)))
                && ($verify === null || $verify($temporary))
                && self::quietly(static fn(): bool => rename($temporary, $path));
        } finally {
            // On every failure, a throwing $verify included, the temporary file goes.
            if (!$written && is_file($temporary)) {
                self::quietly(static fn(): bool => unlink($temporary));
            }
        }

        return $written;
    }

    /**
     * Runs a filesystem call with its PHP warning kept quiet: the failure is its returned `false`.
     *
     * @param Closure(): bool $call
     */
    private static function quietly(Closure $call): bool
    {
        set_error_handler(static fn(): bool => true);
        try {
            return $call();
        } finally {
            restore_error_handler();
        }
    }
}
