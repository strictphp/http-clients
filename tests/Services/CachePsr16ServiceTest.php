<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Services;

use Closure;
use Exception;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use StrictPhp\HttpClients\Tests\Factories;

final class CachePsr16ServiceTest extends TestCase
{
    /**
     * @return array<string|int, array{0: Closure(static):void}>
     */
    public static function data(): array
    {
        return [[static function (self $self) {
            $self->assert();
        }], ];
    }

    /**
     * @param Closure(static):void $assert
     */
    #[DataProvider('data')]
    public function test(Closure $assert): void
    {
        $assert($this);
    }

    public function assert(): void
    {
        $cache = Factories::createCache('psr16service');

        $key = 'foo/bla';
        Assert::assertNull($cache->get($key));
        Assert::assertTrue($cache->set($key, 'lorem ipsum', 1));
        Assert::assertSame('lorem ipsum', $cache->get($key));
        $cache->delete($key);
    }

    /**
     * @return array<string, array{callable(CacheInterface): mixed}>
     */
    public static function provideUnsupportedMethodThrows(): array
    {
        return [
            'clear' => [
                static fn (CacheInterface $cache): bool => $cache->clear(),
            ],
            'getMultiple' => [
                static fn (CacheInterface $cache): iterable => $cache->getMultiple(['key']),
            ],
            'setMultiple' => [
                static fn (CacheInterface $cache): bool => $cache->setMultiple([
                    'key' => 'value',
                ]),
            ],
            'deleteMultiple' => [
                static fn (CacheInterface $cache): bool => $cache->deleteMultiple(['key']),
            ],
            'has' => [
                static fn (CacheInterface $cache): bool => $cache->has('key'),
            ],
        ];
    }

    /**
     * @param callable(CacheInterface): mixed $call
     */
    #[DataProvider('provideUnsupportedMethodThrows')]
    public function testUnsupportedMethodThrows(callable $call): void
    {
        $this->expectExceptionObject(new Exception('not implemented'));

        $call(Factories::createCache('psr16service'));
    }
}
