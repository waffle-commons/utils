<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\File;

use PHPUnit\Framework\Attributes\CoversClass;
use Waffle\Commons\Utils\File\PhpLint;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function unlink;

#[CoversClass(PhpLint::class)]
final class PhpLintTest extends TestCase
{
    public function testTellsValidPhpFromInvalidPhp(): void
    {
        $directory = __DIR__ . '/../../../var/php-lint-test';
        if (!is_dir($directory)) {
            mkdir($directory, 0o755, true);
        }

        file_put_contents($directory . '/valid.php', "<?php\n\ndeclare(strict_types=1);\n\nnamespace App;\n");
        file_put_contents($directory . '/invalid.php', "<?php\n\nnamespace App-Generated;\n");

        try {
            static::assertTrue(PhpLint::passes($directory . '/valid.php'));
            static::assertFalse(PhpLint::passes($directory . '/invalid.php'));
        } finally {
            unlink($directory . '/valid.php');
            unlink($directory . '/invalid.php');
            rmdir($directory);
        }
    }

    /**
     * `frankenphp php-cli -l` runs the file instead of linting it: the lint refuses that binary rather than
     * execute generated code.
     */
    public function testRefusesFrankenPhpWhichRunsTheFileInsteadOfLintingIt(): void
    {
        static::assertFalse(PhpLint::passes(__FILE__, '/usr/local/bin/frankenphp'), 'Refused, never run.');
        static::assertFalse(PhpLint::passes(__FILE__, '/opt/FrankenPHP-1.13'), 'Whatever the binary is called.');
    }

    public function testACheckerThatCannotStartFailsTheCheck(): void
    {
        static::assertFalse(
            PhpLint::passes(__FILE__, '/nonexistent/php'),
            'A checker that cannot start fails the check.',
        );
    }
}
