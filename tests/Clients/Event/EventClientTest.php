<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\Event;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Event\EventClientFactory;
use StrictPhp\HttpClients\Clients\Event\EventConfig;
use StrictPhp\HttpClients\Clients\Event\Events\BeforeRequestEvent;
use StrictPhp\HttpClients\Clients\Event\Events\FailedRequestEvent;
use StrictPhp\HttpClients\Clients\Event\Events\SuccessRequestEvent;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Tests\ClientAssert;
use StrictPhp\HttpClients\Tests\ClientFactory;
use StrictPhp\HttpClients\Tests\RequestFactory;

final class EventClientTest extends TestCase
{
    public function testSuccessDispatchesBeforeAndSuccessEvent(): void
    {
        $dispatcher = new EventDispatcherSpy();
        $response = new Response(200);
        $request = RequestFactory::createGet();

        self::assertSame($response, self::createClient($dispatcher, true, $response)->sendRequest($request));

        self::assertCount(2, $dispatcher->events);
        [$before, $success] = $dispatcher->events;
        self::assertInstanceOf(BeforeRequestEvent::class, $before);
        self::assertSame($request, $before->request);
        self::assertInstanceOf(SuccessRequestEvent::class, $success);
        self::assertSame($response, $success->response);
        self::assertSame($before->id, $success->id);
        self::assertGreaterThanOrEqual($success->start, $success->end);
    }

    public function testFailureDispatchesFailedEvent(): void
    {
        $dispatcher = new EventDispatcherSpy();
        $request = RequestFactory::createGet();
        $exception = new ConnectException('Connection refused', $request);
        $client = self::createClient($dispatcher, true, static fn (): never => throw $exception);

        self::assertSame($exception, ClientAssert::sendAndCatch($client, $request));

        self::assertCount(2, $dispatcher->events);
        self::assertInstanceOf(FailedRequestEvent::class, $dispatcher->events[1]);
        self::assertSame($exception, $dispatcher->events[1]->exception);
    }

    public function testSuccessExceptionDispatchesSuccessEvent(): void
    {
        $dispatcher = new EventDispatcherSpy();
        $response = new Response(404);
        $client = self::createClient(
            $dispatcher,
            true,
            static fn (): never => throw SuccessResponseException::forResponse($response),
        );

        $throwable = ClientAssert::sendAndCatch($client, RequestFactory::createGet());

        self::assertInstanceOf(SuccessResponseException::class, $throwable);

        self::assertCount(2, $dispatcher->events);
        self::assertInstanceOf(SuccessRequestEvent::class, $dispatcher->events[1]);
        self::assertSame($response, $dispatcher->events[1]->response);
    }

    public function testDisabledDispatchesNothing(): void
    {
        $dispatcher = new EventDispatcherSpy();
        $response = new Response(200);

        $client = self::createClient($dispatcher, false, $response);

        self::assertSame($response, $client->sendRequest(RequestFactory::createGet()));
        self::assertSame([], $dispatcher->events);
    }

    /**
     * @param Response|callable(RequestInterface): Response $response
     */
    private static function createClient(
        EventDispatcherSpy $dispatcher,
        bool $enabled,
        Response|callable $response,
    ): ClientInterface {
        $configManager = new ConfigManager();
        $configManager->add('example.com', new EventConfig($enabled));

        return (new EventClientFactory($dispatcher, $configManager))->create(ClientFactory::createMock($response));
    }
}
