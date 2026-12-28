<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Services;

use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Services\FilesystemService;

final class FilesystemServiceTest extends TestCase
{
    private const TempDir = __DIR__ . '/../temp/filesystem-service/';

    public function testPathIsPrefixedByDirectory(): void
    {
        self::assertSame(self::TempDir . 'foo/bar', (new FilesystemService(self::TempDir))->path('foo/bar'));
    }

    public function testMakeDirectoryCreatesDirectory(): void
    {
        $directory = self::TempDir . 'nested/dir';

        if (is_dir($directory)) {
            rmdir($directory);
        }

        self::assertTrue((new FilesystemService(self::TempDir))->makeDirectory('nested/dir'));
        self::assertDirectoryExists($directory);
    }

    /**
     * @return array<string, array{callable(FilesystemService): mixed}>
     */
    public static function provideUnsupportedMethodThrows(): array
    {
        return [
            'exists' => [
                static fn (FilesystemService $service): mixed => $service->exists('a'),
            ],
            'get' => [
                static fn (FilesystemService $service): mixed => $service->get('a'),
            ],
            'readStream' => [
                static fn (FilesystemService $service): mixed => $service->readStream('a'),
            ],
            'put' => [
                static fn (FilesystemService $service): mixed => $service->put('a', 'b'),
            ],
            'putFile' => [
                static fn (FilesystemService $service): mixed => $service->putFile('a'),
            ],
            'putFileAs' => [
                static fn (FilesystemService $service): mixed => $service->putFileAs('a', 'b'),
            ],
            'writeStream' => [
                static fn (FilesystemService $service): mixed => $service->writeStream('a', STDIN),
            ],
            'getVisibility' => [
                static fn (FilesystemService $service): mixed => $service->getVisibility('a'),
            ],
            'setVisibility' => [
                static fn (FilesystemService $service): mixed => $service->setVisibility('a', 'public'),
            ],
            'prepend' => [
                static fn (FilesystemService $service): mixed => $service->prepend('a', 'b'),
            ],
            'append' => [
                static fn (FilesystemService $service): mixed => $service->append('a', 'b'),
            ],
            'delete' => [
                static fn (FilesystemService $service): mixed => $service->delete('a'),
            ],
            'copy' => [
                static fn (FilesystemService $service): mixed => $service->copy('a', 'b'),
            ],
            'move' => [
                static fn (FilesystemService $service): mixed => $service->move('a', 'b'),
            ],
            'size' => [
                static fn (FilesystemService $service): mixed => $service->size('a'),
            ],
            'lastModified' => [
                static fn (FilesystemService $service): mixed => $service->lastModified('a'),
            ],
            'files' => [
                static fn (FilesystemService $service): mixed => $service->files(),
            ],
            'allFiles' => [
                static fn (FilesystemService $service): mixed => $service->allFiles(),
            ],
            'directories' => [
                static fn (FilesystemService $service): mixed => $service->directories(),
            ],
            'allDirectories' => [
                static fn (FilesystemService $service): mixed => $service->allDirectories(),
            ],
            'deleteDirectory' => [
                static fn (FilesystemService $service): mixed => $service->deleteDirectory('a'),
            ],
        ];
    }

    /**
     * @param callable(FilesystemService): mixed $call
     */
    #[DataProvider('provideUnsupportedMethodThrows')]
    public function testUnsupportedMethodThrows(callable $call): void
    {
        $this->expectExceptionObject(new Exception('not implemented'));

        $call(new FilesystemService(self::TempDir));
    }
}
