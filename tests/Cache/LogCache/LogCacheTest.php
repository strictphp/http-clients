<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Cache\LogCache;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Cache\LogCache\LogCache;
use StrictPhp\HttpClients\Tests\ArrayCache;

final class LogCacheTest extends TestCase
{
    public function testEveryOperationIsDelegatedAndLogged(): void
    {
        $logger = new LoggerMock();
        $cache = new LogCache(new ArrayCache(), $logger);

        self::assertTrue($cache->set('foo', 'bar', 60));
        self::assertSame('bar', $cache->get('foo'));
        self::assertTrue($cache->has('foo'));
        self::assertTrue($cache->delete('foo'));
        self::assertTrue($cache->setMultiple([
            'a' => 1,
            'b' => 2,
        ]));
        self::assertSame([
            'a' => 1,
            'b' => 2,
        ], $cache->getMultiple(['a', 'b']));
        self::assertTrue($cache->deleteMultiple(['a', 'b']));
        self::assertTrue($cache->clear());

        self::assertSame([
            'strictphp: cache set foo',
            'strictphp: cache get foo',
            'strictphp: cache has foo',
            'strictphp: cache del foo',
            'strictphp: cache mset a, b',
            'strictphp: cache mget a, b',
            'strictphp: cache mdel a, b',
            'strictphp: cache clear ',
        ], array_column($logger->records, 'message'));
        self::assertSame([
            'action' => 'set',
            'key' => 'foo',
        ], $logger->records[0]['context']);
        self::assertSame([
            'action' => 'mset',
            'key' => ['a', 'b'],
        ], $logger->records[4]['context']);
    }

    public function testDataAreLoggedWhenEnabled(): void
    {
        $logger = new LoggerMock();
        $cache = new LogCache(new ArrayCache(), $logger, true);

        $cache->set('foo', 'bar', 60);
        $cache->get('foo', 'default');

        self::assertSame([
            [
                'action' => 'set',
                'key' => 'foo',
                'value' => 'bar',
                'ttl' => 60,
            ],
            [
                'action' => 'get',
                'key' => 'foo',
                'default' => 'default',
            ],
        ], array_column($logger->records, 'context'));
    }

    public function testLongKeyIsShortenedInMessage(): void
    {
        $logger = new LoggerMock();
        $key = str_repeat('k', 30);

        (new LogCache(new ArrayCache(), $logger))->has($key);

        self::assertSame('strictphp: cache has ' . str_repeat('k', 25), $logger->records[0]['message']);
        self::assertSame($key, $logger->records[0]['context']['key']);
    }
}
