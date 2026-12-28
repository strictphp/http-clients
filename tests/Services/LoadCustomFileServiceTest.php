<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Services;

use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Services\LoadCustomFileService;

final class LoadCustomFileServiceTest extends TestCase
{
    private const TempFile = __DIR__ . '/../temp/load-custom-file.shttp';

    public function testGetUnserializesFile(): void
    {
        file_put_contents(self::TempFile, serialize([
            'foo' => 'bar',
        ]));

        self::assertSame([
            'foo' => 'bar',
        ], (new LoadCustomFileService())->get(self::TempFile));
    }

    public function testGetReturnsDefaultForMissingFile(): void
    {
        self::assertSame('default', (new LoadCustomFileService())->get(__DIR__ . '/missing', 'default'));
    }

    public function testDeleteRemovesFile(): void
    {
        file_put_contents(self::TempFile, 'content');
        $service = new LoadCustomFileService();

        self::assertTrue($service->delete(self::TempFile));
        self::assertFileDoesNotExist(self::TempFile);
        self::assertFalse($service->delete(self::TempFile));
    }

    /**
     * @return array<string, array{callable(LoadCustomFileService): mixed}>
     */
    public static function provideUnsupportedMethodThrows(): array
    {
        return [
            'set' => [
                static fn (LoadCustomFileService $service): bool => $service->set('key', 'value'),
            ],
            'clear' => [
                static fn (LoadCustomFileService $service): bool => $service->clear(),
            ],
            'getMultiple' => [
                static fn (LoadCustomFileService $service): iterable => $service->getMultiple(['key']),
            ],
            'setMultiple' => [
                static fn (LoadCustomFileService $service): bool => $service->setMultiple([
                    'key' => 'value',
                ]),
            ],
            'deleteMultiple' => [
                static fn (LoadCustomFileService $service): bool => $service->deleteMultiple(['key']),
            ],
            'has' => [
                static fn (LoadCustomFileService $service): bool => $service->has('key'),
            ],
        ];
    }

    /**
     * @param callable(LoadCustomFileService): mixed $call
     */
    #[DataProvider('provideUnsupportedMethodThrows')]
    public function testUnsupportedMethodThrows(callable $call): void
    {
        $this->expectExceptionObject(new Exception('not implemented'));

        $call(new LoadCustomFileService());
    }
}
