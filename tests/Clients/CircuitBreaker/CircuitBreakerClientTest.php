<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\CircuitBreaker;

use DateTimeImmutable;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use StrictPhp\HttpClients\Clients\CircuitBreaker\CircuitBreakerClient;
use StrictPhp\HttpClients\Clients\CircuitBreaker\CircuitBreakerConfig;
use StrictPhp\HttpClients\Exceptions\ServiceUnavailableException;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Tests\Factories;
use Symfony\Component\Clock\MockClock;
use Throwable;

final class CircuitBreakerClientTest extends TestCase
{
    private const Host = 'example.com';

    /**
     * Waiting time in minutes after the n-th failure in a row.
     */
    public function testWaitingTimeGrowsByFibonacciUpToMaximum(): void
    {
        [$breaker, $server, $clock] = $this->create(new CircuitBreakerConfig(true, 60));

        foreach ([1, 2, 3, 5, 8, 13, 21, 34, 55, 60, 60] as $minutes) {
            $calls = $server->calls;
            self::assertSendThrows($breaker, ConnectException::class);
            self::assertSame($calls + 1, $server->calls);

            $clock->sleep($minutes * 60 - 1);
            self::assertSendThrows($breaker, ServiceUnavailableException::class);
            self::assertSame($calls + 1, $server->calls);

            $clock->sleep(1);
        }
    }

    public function testMaximumWaitingTimeIsConfigurable(): void
    {
        [$breaker, $server, $clock] = $this->create(new CircuitBreakerConfig(true, 4));

        foreach ([1, 2, 3, 4, 4] as $minutes) {
            self::assertSendThrows($breaker, ConnectException::class);
            $clock->sleep($minutes * 60 - 1);
            self::assertSendThrows($breaker, ServiceUnavailableException::class);
            $clock->sleep(1);
        }

        self::assertSame(5, $server->calls);
    }

    public function testSuccessForgetsPreviousFailures(): void
    {
        [$breaker, $server, $clock] = $this->create(new CircuitBreakerConfig(true, 60));

        self::assertSendThrows($breaker, ConnectException::class);
        $clock->sleep(60);
        self::assertSendThrows($breaker, ConnectException::class);
        $clock->sleep(120);
        $server->isDown = false;
        self::assertSame(200, self::send($breaker)->getStatusCode());

        $server->isDown = true;
        self::assertSendThrows($breaker, ConnectException::class);
        $clock->sleep(60);
        self::assertSendThrows($breaker, ConnectException::class);
    }

    public function testDisabledHostIsAlwaysCalled(): void
    {
        [$breaker, $server] = $this->create(new CircuitBreakerConfig(false, 60));

        self::assertSendThrows($breaker, ConnectException::class);
        self::assertSendThrows($breaker, ConnectException::class);
        self::assertSame(2, $server->calls);
    }

    /**
     * @return array{CircuitBreakerClient, ServerMock, MockClock}
     */
    private function create(CircuitBreakerConfig $config): array
    {
        $server = new ServerMock();
        $clock = new MockClock(new DateTimeImmutable('2026-12-17 12:00:00'));
        $configManager = new ConfigManager();
        $configManager->add(self::Host, $config);
        $cache = Factories::createCache('circuit-breaker/' . $this->name());
        $cache->delete('http.clients.circuit.breaker.' . self::Host);

        return [new CircuitBreakerClient($server, $cache, $clock, $configManager), $server, $clock];
    }

    /**
     * @param class-string<Throwable> $exception
     */
    private static function assertSendThrows(ClientInterface $client, string $exception): void
    {
        try {
            self::send($client);
            self::fail(sprintf('Expected %s was not thrown.', $exception));
        } catch (Throwable $throwable) {
            self::assertInstanceOf($exception, $throwable);
        }
    }

    private static function send(ClientInterface $client): ResponseInterface
    {
        return $client->sendRequest(new Request('GET', 'https://' . self::Host . '/weather'));
    }
}
