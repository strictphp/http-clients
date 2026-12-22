<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Clients\CacheResponse\CacheResponseConfig;
use StrictPhp\HttpClients\Clients\CircuitBreaker\CircuitBreakerConfig;
use StrictPhp\HttpClients\Clients\CustomResponse\CustomResponseConfig;
use StrictPhp\HttpClients\Clients\Event\EventConfig;
use StrictPhp\HttpClients\Clients\Retry\RetryConfig;
use StrictPhp\HttpClients\Clients\Sleep\SleepConfig;
use StrictPhp\HttpClients\Clients\Store\StoreConfig;

final class ConfigTest extends TestCase
{
    /**
     * @return array<string, array{object{enabled: bool}}>
     */
    public static function provideDefaultIsDisabled(): array
    {
        return [
            'cache response' => [new CacheResponseConfig()],
            'circuit breaker' => [new CircuitBreakerConfig()],
            'custom response' => [new CustomResponseConfig()],
            'event' => [new EventConfig()],
            'sleep' => [new SleepConfig()],
            'store' => [new StoreConfig()],
        ];
    }

    /**
     * @param object{enabled: bool} $config
     */
    #[DataProvider('provideDefaultIsDisabled')]
    public function testDefaultIsDisabled(object $config): void
    {
        self::assertFalse($config->enabled);
    }

    public function testRetryIsDisabledByDefault(): void
    {
        self::assertSame(1, (new RetryConfig())->tries);
    }
}
