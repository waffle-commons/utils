<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\File;

use RuntimeException;

use function fclose;
use function proc_close;
use function proc_open;
use function restore_error_handler;
use function set_error_handler;
use function stream_get_contents;

/**
 * Checks a generated PHP file's syntax out of process (`php -l`), before it replaces a real one: the code
 * generators' backstop behind their own input grammars.
 */
final readonly class PhpLint
{
    /**
     * @param string $php The PHP binary that lints: the running one by default.
     *
     * @throws RuntimeException When the PHP syntax checker cannot be started.
     */
    public static function passes(string $path, string $php = PHP_BINARY): bool
    {
        $pipes = [];
        // Its start-up warning is kept quiet, without `@`: a checker that cannot start is the exception below.
        set_error_handler(static fn(): bool => true);
        try {
            $process = proc_open([$php, '-l', $path], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        } finally {
            restore_error_handler();
        }

        if ($process === false) {
            throw new RuntimeException('Failed to spawn the PHP syntax checker.');
        }

        // Every pipe is drained before it is closed: an unread pipe can make the child receive SIGPIPE while it
        // writes "No syntax errors", turning a valid file into a false failure.
        foreach ($pipes as $pipe) {
            stream_get_contents($pipe);
            fclose($pipe);
        }

        return proc_close($process) === 0;
    }
}
