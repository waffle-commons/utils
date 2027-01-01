<?php

declare(strict_types=1);

namespace Waffle\Commons\Utils\File;

use Waffle\Commons\Utils\Error\ErrorCapture;

use function basename;
use function fclose;
use function proc_close;
use function proc_open;
use function str_contains;
use function stream_get_contents;
use function strtolower;

/**
 * Checks a generated PHP file's syntax out of process (`php -l`), before it replaces a real one: the code
 * generators' backstop behind their own input grammars.
 */
final readonly class PhpLint
{
    /**
     * False when the file does not parse, and also when it cannot be checked (fail closed): the checker cannot
     * start, or the binary is frankenphp. Run code generators with the php CLI.
     *
     * @param string $php The PHP binary that lints: the running one by default.
     */
    public static function passes(string $path, string $php = PHP_BINARY): bool
    {
        // Under FrankenPHP's CLI, PHP_BINARY is frankenphp itself, and `frankenphp php-cli -l` does not lint: it
        // RUNS the file. Never hand it a generated file: the check fails, so the caller fails closed.
        if (str_contains(strtolower(basename($php)), 'frankenphp')) {
            return false;
        }

        // Its start-up warning is kept quiet, without `@`: a checker that cannot start fails the check.
        [$passes] = ErrorCapture::run(static fn(): bool => self::run($php, $path));

        return $passes;
    }

    private static function run(string $php, string $path): bool
    {
        $pipes = [];
        $process = proc_open([$php, '-l', $path], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if ($process === false) {
            return false;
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
