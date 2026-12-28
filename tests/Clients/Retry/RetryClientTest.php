<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\Retry;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use StrictPhp\HttpClients\Clients\Retry\RetryClientFactory;
use StrictPhp\HttpClients\Clients\Retry\RetryConfig;
use StrictPhp\HttpClients\Exceptions\LogicException;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Tests\ClientFactory;
use StrictPhp\HttpClients\Tests\RequestFactory;

final class RetryClientTest extends TestCase
{
    public function testRetriesUntilSuccess(): void
    {
        $response = new Response(200);
        $client = self::createClient(new RetryConfig(3), [self::connectFailure(), self::connectFailure(), $response]);

        self::assertSame($response, $client->sendRequest(RequestFactory::createGet()));
    }

    public function testLastFailureIsThrown(): void
    {
        $client = self::createClient(new RetryConfig(2), [self::connectFailure(), self::connectFailure()]);

        $this->expectException(ConnectException::class);
        $client->sendRequest(RequestFactory::createGet());
    }

    public function testForeignExceptionIsNotRetried(): void
    {
        $client = self::createClient(
            new RetryConfig(3),
            [
                static fn (): never => throw new RuntimeException('foreign'),
                new Response(200),
            ],
        );

        $this->expectExceptionObject(new RuntimeException('foreign'));
        $client->sendRequest(RequestFactory::createGet());
    }

    public function testZeroTriesIsInvalid(): void
    {
        $client = self::createClient(new RetryConfig(0), []); // @phpstan-ignore argument.type

        $this->expectExceptionObject(new LogicException('Number of tries invalid.'));
        $client->sendRequest(RequestFactory::createGet());
    }

    /**
     * @param list<Response|callable(RequestInterface): Response> $responses
     */
    private static function createClient(RetryConfig $config, array $responses): ClientInterface
    {
        $configManager = new ConfigManager();
        $configManager->add('example.com', $config);

        return (new RetryClientFactory($configManager))->create(ClientFactory::createMock($responses));
    }

    /**
     * @return callable(RequestInterface): never
     */
    private static function connectFailure(): callable
    {
        return static fn (RequestInterface $request): never => throw new ConnectException('Connection refused', $request);
    }
}
