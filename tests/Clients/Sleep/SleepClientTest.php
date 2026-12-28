<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\Sleep;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Clients\Sleep\SleepClientFactory;
use StrictPhp\HttpClients\Clients\Sleep\SleepConfig;
use StrictPhp\HttpClients\Exceptions\LogicException;
use StrictPhp\HttpClients\Helpers\Time;
use StrictPhp\HttpClients\Managers\ConfigManager;
use StrictPhp\HttpClients\Tests\ClientFactory;
use StrictPhp\HttpClients\Tests\RequestFactory;

final class SleepClientTest extends TestCase
{
    public function testSecondRequestToSameHostWaits(): void
    {
        $configManager = new ConfigManager();
        $configManager->add('example.com', new SleepConfig(20, 21, true));
        $client = (new SleepClientFactory($configManager))->create(ClientFactory::createMockOkThenCreated());

        self::assertSame(200, $client->sendRequest(RequestFactory::createGet())->getStatusCode());
        $start = Time::milli();
        self::assertSame(201, $client->sendRequest(RequestFactory::createGet())->getStatusCode());

        self::assertGreaterThanOrEqual(15, Time::milli() - $start);
    }

    public function testDisabledDoesNotWait(): void
    {
        $configManager = new ConfigManager();
        $configManager->add('example.com', new SleepConfig(5000, 5001, false));
        $client = (new SleepClientFactory($configManager))->create(ClientFactory::createMockOkThenCreated());

        $start = Time::milli();
        self::assertSame(200, $client->sendRequest(RequestFactory::createGet())->getStatusCode());
        self::assertSame(201, $client->sendRequest(RequestFactory::createGet())->getStatusCode());

        self::assertLessThan(1000, Time::milli() - $start);
    }

    public function testFromMustBeLowerThanTo(): void
    {
        $this->expectExceptionObject(new LogicException('Parameter $from is higher than $to.'));

        new SleepConfig(10, 10);
    }
}
