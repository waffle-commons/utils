<?php

declare(strict_types=1);

namespace WaffleTests\Commons\Utils\File;

use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Waffle\Commons\Utils\File\AtomicFile;
use WaffleTests\Commons\Utils\AbstractTestCase as TestCase;

use function file_get_contents;
use function file_put_contents;
use function fileperms;
use function glob;
use function is_dir;
use function mkdir;
use function rmdir;
use function unlink;

#[CoversClass(AtomicFile::class)]
final class AtomicFileTest extends TestCase
{
    private string $directory = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = __DIR__ . '/../../../var/atomic-file-test';
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0o755, true);
        }
    }

    #[\Override]
    protected function tearDown(): void
    {
        $files = glob($this->directory . '/{,.}*', GLOB_BRACE);
        foreach ($files === false ? [] : $files as $file) {
            if (!is_file($file)) {
                continue;
            }

            unlink($file);
        }

        rmdir($this->directory);
        parent::tearDown();
    }

    public function testWritesTheContentsAndLeavesNoTemporaryFile(): void
    {
        $path = $this->directory . '/out.txt';

        static::assertTrue(AtomicFile::write($path, 'hello'));

        static::assertSame('hello', file_get_contents($path));
        static::assertSame([$path], glob($this->directory . '/*'), 'No temporary file is left.');
    }

    public function testReplacesAnExistingFileWholly(): void
    {
        $path = $this->directory . '/out.txt';
        file_put_contents($path, 'old and longer');

        static::assertTrue(AtomicFile::write($path, 'new'));

        static::assertSame('new', file_get_contents($path));
    }

    public function testAppliesTheModeBeforeTheFileAppears(): void
    {
        $path = $this->directory . '/secret.txt';

        static::assertTrue(AtomicFile::write($path, 's', mode: 0o600));

        static::assertSame(0o600, fileperms($path) & 0o777);
    }

    public function testAVerificationThatFailsLeavesTheTargetAndNoTemporaryFile(): void
    {
        $path = $this->directory . '/out.php';
        file_put_contents($path, 'kept');
        $seen = '';

        static::assertFalse(AtomicFile::write($path, 'refused', verify: static function (string $temporary) use (
            &$seen,
        ): bool {
            $seen = $temporary;

            return false;
        }));

        static::assertSame('kept', file_get_contents($path), 'The target is untouched.');
        static::assertFileDoesNotExist($seen, 'The temporary file is removed.');
        static::assertMatchesRegularExpression(
            '/\.[0-9a-f]{32}\.tmp$/',
            $seen,
            'An unpredictable temporary name, next to the target.',
        );
    }

    public function testAVerificationThatThrowsLeavesNoTemporaryFileAndRethrows(): void
    {
        $path = $this->directory . '/out.php';

        try {
            AtomicFile::write(
                $path,
                'x',
                verify: static fn(string $temporary): bool => throw new RuntimeException('no checker'),
            );
            static::fail('The exception was swallowed.');
        } catch (RuntimeException $exception) {
            static::assertSame('no checker', $exception->getMessage());
        }

        static::assertSame([], glob($this->directory . '/*'), 'No temporary file, no target.');
    }

    public function testARenameThatFailsLeavesNoTemporaryFile(): void
    {
        $path = $this->directory . '/target';
        mkdir($path);

        static::assertFalse(AtomicFile::write($path, 'x'), 'A directory cannot be replaced by a file.');

        static::assertSame([$path], glob($this->directory . '/*'));
        rmdir($path);
    }

    public function testAWriteThatCannotHappenReturnsFalseAndLeavesNothing(): void
    {
        static::assertFalse(AtomicFile::write($this->directory . '/missing/out.txt', 'x'));

        static::assertSame([], glob($this->directory . '/*'));
    }
}
