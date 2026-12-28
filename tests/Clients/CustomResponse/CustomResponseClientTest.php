<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\CustomResponse;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use StrictPhp\HttpClients\Clients\CustomResponse\CustomResponseClientFactory;
use StrictPhp\HttpClients\Clients\CustomResponse\CustomResponseConfig;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Tests\ClientFactory;
use StrictPhp\HttpClients\Tests\RequestFactory;

final class CustomResponseClientTest extends TestCase
{
    public function testEnabledReturnsCustomContent(): void
    {
        $client = self::createClient(new CustomResponseConfig(true, 'custom'));

        $response = $client->sendRequest(RequestFactory::createGet());

        self::assertSame('custom', (string) $response->getBody());
    }

    public function testDisabledReturnsResponseOfInnerClient(): void
    {
        $client = self::createClient(new CustomResponseConfig(false, 'custom'));

        $response = $client->sendRequest(RequestFactory::createGet());

        self::assertSame('inner', (string) $response->getBody());
    }

    private static function createClient(CustomResponseConfig $config): ClientInterface
    {
        $configManager = new ConfigManager();
        $configManager->add('example.com', $config);

        return (new CustomResponseClientFactory($configManager))->create(ClientFactory::createMock(new Response(body: 'inner')));
    }
}
