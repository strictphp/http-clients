<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Managers;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Clients\Retry\RetryConfig;
use StrictPhp\HttpClients\Clients\Store\StoreConfig;
use StrictPhp\HttpClients\Exceptions\LogicException;
use StrictPhp\HttpClients\Managers\ConfigManager;

final class ConfigManagerTest extends TestCase
{
    public function testHostConfigOverridesDefault(): void
    {
        $configManager = new ConfigManager();
        $configManager->addDefault([new StoreConfig(true), new RetryConfig(2)]);
        $configManager->add('example.com', new StoreConfig(false));

        self::assertFalse($configManager->get(StoreConfig::class, 'example.com')->enabled);
        self::assertTrue($configManager->get(StoreConfig::class, 'other.com')->enabled);
        self::assertSame(2, $configManager->get(RetryConfig::class, 'example.com')->tries);
    }

    public function testDefaultCanBeAddedOnlyOnce(): void
    {
        $configManager = new ConfigManager();
        $configManager->addDefault(new StoreConfig(true));

        $this->expectExceptionObject(new LogicException(sprintf('Default config for "%s" already exists.', StoreConfig::class)));
        $configManager->addDefault(new StoreConfig(false));
    }
}
