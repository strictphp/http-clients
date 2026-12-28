<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\CacheResponse;

use DateTimeImmutable;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use StrictPhp\HttpClients\Clients\CacheResponse\CacheResponseClientFactory;
use StrictPhp\HttpClients\Clients\CacheResponse\CacheResponseConfig;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Services\RelativeDateToTtlService;
use StrictPhp\HttpClients\Services\SerializableResponseService;
use StrictPhp\HttpClients\Tests\ArrayCache;
use StrictPhp\HttpClients\Tests\ClientFactory;
use StrictPhp\HttpClients\Tests\Factories;
use StrictPhp\HttpClients\Tests\RequestFactory;
use Symfony\Component\Clock\MockClock;

final class CacheResponseClientTest extends TestCase
{
    public function testSecondRequestIsServedFromCache(): void
    {
        $client = self::createClient(new CacheResponseConfig(60, enabled: true), new ArrayCache(), [
            new Response(200, [], 'first'),
        ]);
        $request = RequestFactory::createGet();

        self::assertSame('first', (string) $client->sendRequest($request)->getBody());
        self::assertSame('first', (string) $client->sendRequest($request)->getBody());
    }

    public function testSaveOnlyAlwaysCallsInnerClient(): void
    {
        $cache = new ArrayCache();
        $client = self::createClient(new CacheResponseConfig(60, saveOnly: true, enabled: true), $cache, [
            new Response(200, [], 'first'),
            new Response(200, [], 'second'),
        ]);
        $request = RequestFactory::createGet();

        self::assertSame('first', (string) $client->sendRequest($request)->getBody());
        self::assertSame('second', (string) $client->sendRequest($request)->getBody());
        self::assertCount(1, $cache->values);
    }

    public function testDisabledDoesNotTouchCache(): void
    {
        $cache = new ArrayCache();
        $client = self::createClient(new CacheResponseConfig(60), $cache, [
            new Response(200, [], 'first'),
            new Response(200, [], 'second'),
        ]);
        $request = RequestFactory::createGet();

        self::assertSame('first', (string) $client->sendRequest($request)->getBody());
        self::assertSame('second', (string) $client->sendRequest($request)->getBody());
        self::assertSame([], $cache->values);
    }

    /**
     * @return array<string, array{int|string, int}>
     */
    public static function provideTtlIsResolved(): array
    {
        return [
            'empty string' => ['', 0],
            'numeric string' => ['90', 90],
            'seconds' => [120, 120],
            'end of day' => [CacheResponseConfig::TtlEndOfDay, 12 * 3600],
            'time' => ['13:30', 5400],
            'relative date' => ['+2 hours', 7200],
        ];
    }

    #[DataProvider('provideTtlIsResolved')]
    public function testTtlIsResolved(int|string $ttl, int $expected): void
    {
        $cache = new ArrayCache();
        $client = self::createClient(new CacheResponseConfig($ttl, enabled: true), $cache, [new Response(200)]);

        $client->sendRequest(RequestFactory::createGet());

        self::assertSame([$expected], array_values($cache->ttls));
    }

    /**
     * @param list<Response> $responses
     */
    private static function createClient(CacheResponseConfig $config, ArrayCache $cache, array $responses): ClientInterface
    {
        $configManager = new ConfigManager();
        $configManager->add('example.com', $config);
        $serializableResponseService = new SerializableResponseService(
            Factories::createCacheKeyToFileInfoTransformer('cache-response'),
            Factories::createFileFactory(),
            Factories::createFindExtensionFromHeadersAction(),
        );
        $relativeDateToTtlService = new RelativeDateToTtlService(new MockClock(new DateTimeImmutable('2026-12-28 12:00:00')));

        $factory = new CacheResponseClientFactory($cache, $serializableResponseService, $configManager, $relativeDateToTtlService);

        return $factory->create(ClientFactory::createMock($responses));
    }
}
