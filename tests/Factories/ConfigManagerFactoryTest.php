<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Factories;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Clients\CacheResponse\CacheResponseConfig;
use StrictPhp\HttpClients\Clients\Retry\RetryConfig;
use StrictPhp\HttpClients\Clients\Sleep\SleepConfig;
use StrictPhp\HttpClients\Clients\Store\StoreConfig;
use StrictPhp\HttpClients\Factories\ConfigManagerFactory;

final class ConfigManagerFactoryTest extends TestCase
{
    public function testConfigIsBuiltFromAliasesClassesAndObjects(): void
    {
        $sleep = new SleepConfig(100, 200, true);

        $configManager = (new ConfigManagerFactory())->create([
            'default' => [
                'retry' => [
                    'tries' => 3,
                ],
            ],
            'example.com' => [
                CacheResponseConfig::class => [
                    'ttl' => 60,
                    'enabled' => true,
                ],
                StoreConfig::class => null,
                $sleep,
            ],
        ]);

        self::assertSame(3, $configManager->get(RetryConfig::class, 'example.com')->tries);
        self::assertSame(60, $configManager->get(CacheResponseConfig::class, 'example.com')->ttl);
        self::assertSame($sleep, $configManager->get(SleepConfig::class, 'example.com'));
        self::assertFalse($configManager->get(StoreConfig::class, 'example.com')->enabled);
        self::assertFalse($configManager->get(CacheResponseConfig::class, 'other.com')->enabled);
    }

    public function testCustomDefaultKeyAndAlias(): void
    {
        $configManager = (new ConfigManagerFactory('*', [
            'myStore' => StoreConfig::class,
        ]))->create([
            '*' => [
                'myStore' => [
                    'enabled' => true,
                ],
            ],
        ]);

        self::assertTrue($configManager->get(StoreConfig::class, 'example.com')->enabled);
    }
}
