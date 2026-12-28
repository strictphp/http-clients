<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\Store;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Actions\StreamAction;
use StrictPhp\HttpClients\Clients\Event\Actions\MakePathAction;
use StrictPhp\HttpClients\Clients\Store\StoreClientFactory;
use StrictPhp\HttpClients\Clients\Store\StoreConfig;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Requests\SaveForPhpstormRequest;
use StrictPhp\HttpClients\Responses\SaveResponse;
use StrictPhp\HttpClients\Services\FilesystemService;
use StrictPhp\HttpClients\Tests\ClientAssert;
use StrictPhp\HttpClients\Tests\ClientFactory;
use StrictPhp\HttpClients\Tests\Clients\Event\SuccessResponseException;
use StrictPhp\HttpClients\Tests\Factories;

final class StoreClientTest extends TestCase
{
    private const TempDir = __DIR__ . '/../../temp/store/';

    public function testSuccessStoresRequestAndResponse(): void
    {
        $host = 'success.example.com';
        $response = new Response(200, [
            'Content-Type' => 'application/json',
        ], '{"ok":true}');
        $client = self::createClient($host, new StoreConfig(true), $response);

        self::assertSame($response, $client->sendRequest(new Request('POST', "https://{$host}/", [
            'Accept' => 'application/json',
        ], 'body')));

        self::assertSame(['REQ.http', 'RES.200.headers', 'RES.200.json', 'RES.200.shttp'], self::storedFiles($host));
        self::assertStringContainsString('POST https://success.example.com/', self::storedContent($host, 'REQ.http'));
        self::assertStringContainsString('Content-Type: application/json', self::storedContent($host, 'RES.200.headers'));
        self::assertSame('{"ok":true}' . "\n", self::storedContent($host, 'RES.200.json'));
    }

    public function testFailureStoresRequest(): void
    {
        $host = 'failure.example.com';
        $client = self::createClient(
            $host,
            new StoreConfig(true),
            static fn (RequestInterface $request): never => throw new ConnectException('Connection refused', $request),
        );

        self::assertInstanceOf(ConnectException::class, ClientAssert::sendAndCatch($client, new Request('GET', "https://{$host}/")));

        self::assertSame(['REQ.http'], self::storedFiles($host));
    }

    public function testSuccessExceptionStoresResponse(): void
    {
        $host = 'success-exception.example.com';
        $client = self::createClient(
            $host,
            new StoreConfig(true, serialized: false),
            static fn (): never => throw SuccessResponseException::forResponse(new Response(404)),
        );

        self::assertInstanceOf(SuccessResponseException::class, ClientAssert::sendAndCatch($client, new Request('GET', "https://{$host}/")));

        self::assertSame(['REQ.http', 'RES.404.headers', 'RES.404.txt'], self::storedFiles($host));
    }

    public function testOnFailAndOnSuccessDisabledStoreNothing(): void
    {
        $host = 'quiet.example.com';
        $client = self::createClient($host, new StoreConfig(true, onFail: false, onSuccess: false), [
            new Response(200),
            static fn (RequestInterface $request): never => throw new ConnectException('Connection refused', $request),
        ]);

        $client->sendRequest(new Request('GET', "https://{$host}/"));

        self::assertInstanceOf(ConnectException::class, ClientAssert::sendAndCatch($client, new Request('GET', "https://{$host}/")));

        self::assertSame([], self::storedFiles($host));
    }

    public function testDisabledStoresNothing(): void
    {
        $host = 'disabled.example.com';
        $response = new Response(200);
        $client = self::createClient($host, new StoreConfig(false), $response);

        self::assertSame($response, $client->sendRequest(new Request('GET', "https://{$host}/")));
        self::assertSame([], self::storedFiles($host));
    }

    /**
     * @param Response|callable(RequestInterface): Response|list<Response|callable(RequestInterface): Response> $responses
     */
    private static function createClient(string $host, StoreConfig $config, Response|callable|array $responses): ClientInterface
    {
        foreach (self::storedPaths($host) as $path) {
            unlink($path);
        }

        $configManager = new ConfigManager();
        $configManager->add($host, $config);
        $fileFactory = Factories::createFileFactory(new FilesystemService(self::TempDir));
        $makePathAction = new MakePathAction();
        $streamAction = new StreamAction();
        $saveForPhpstormRequest = new SaveForPhpstormRequest(
            $fileFactory,
            $makePathAction,
            new SaveResponse($fileFactory, $makePathAction, Factories::createFindExtensionFromHeadersAction(), $streamAction),
            $streamAction,
        );

        return (new StoreClientFactory($saveForPhpstormRequest, $configManager))->create(ClientFactory::createMock($responses));
    }

    /**
     * @return list<string> file suffixes after request id
     */
    private static function storedFiles(string $host): array
    {
        $suffixes = [];
        foreach (self::storedPaths($host) as $path) {
            $suffixes[] = explode('.', basename($path), 2)[1];
        }

        sort($suffixes);

        return $suffixes;
    }

    private static function storedContent(string $host, string $suffix): string
    {
        $paths = glob(self::TempDir . "*/{$host}/*/*.{$suffix}");
        self::assertNotFalse($paths);
        self::assertCount(1, $paths);

        return (string) file_get_contents($paths[0]);
    }

    /**
     * @return list<string>
     */
    private static function storedPaths(string $host): array
    {
        $paths = glob(self::TempDir . "*/{$host}/*/*");
        self::assertNotFalse($paths);

        return $paths;
    }
}
