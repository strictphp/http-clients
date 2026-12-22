<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Clients\CircuitBreaker;

use Psr\Clock\ClockInterface;
use Psr\Http\Client\ClientInterface;
use Psr\SimpleCache\CacheInterface;
use StrictPhp\HttpClients\Contracts\ClientFactoryContract;
use StrictPhp\HttpClients\Managers\ConfigManager;

final readonly class CircuitBreakerClientFactory implements ClientFactoryContract
{
    public function __construct(
        private CacheInterface $cache,
        private ClockInterface $clock,
        private ConfigManager $configManager,
    ) {
    }

    public function create(ClientInterface $client): ClientInterface
    {
        return new CircuitBreakerClient($client, $this->cache, $this->clock, $this->configManager);
    }
}
