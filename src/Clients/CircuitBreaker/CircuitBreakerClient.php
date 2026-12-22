<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Clients\CircuitBreaker;

use Psr\Clock\ClockInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\SimpleCache\CacheInterface;
use StrictPhp\HttpClients\Exceptions\ServiceUnavailableException;
use StrictPhp\HttpClients\Helpers\Fibonacci;
use StrictPhp\HttpClients\Managers\ConfigManager;

/**
 * Stops calling a host which is down. Every failure in a row prolongs the pause by the Fibonacci sequence
 * (1, 2, 3, 5, 8, ... minutes) up to the configured maximum.
 */
final readonly class CircuitBreakerClient implements ClientInterface
{
    public function __construct(
        private ClientInterface $client,
        private CacheInterface $cache,
        private ClockInterface $clock,
        private ConfigManager $configManager,
    ) {
    }

    /**
     * @throws ClientExceptionInterface
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $host = $request->getUri()->getHost();
        $config = $this->configManager->get(CircuitBreakerConfig::class, $host);

        if ($config->enabled === false) {
            return $this->client->sendRequest($request);
        }

        $key = 'http.clients.circuit.breaker.' . $host;
        $outage = $this->cache->get($key);

        if ($outage instanceof Outage) {
            $this->checkPause($host, $outage, $config->maxWaitMinutes);
        }

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $clientException) {
            $this->cache->set($key, $this->nextOutage($outage));

            throw $clientException;
        }

        if ($outage instanceof Outage) {
            $this->cache->delete($key);
        }

        return $response;
    }

    private function nextOutage(mixed $previous): Outage
    {
        $failures = 1;

        if ($previous instanceof Outage) {
            $failures += $previous->failures;
        }

        return new Outage($failures, $this->clock->now());
    }

    /**
     * @param positive-int $maxWaitMinutes
     *
     * @throws ServiceUnavailableException
     */
    private function checkPause(string $host, Outage $outage, int $maxWaitMinutes): void
    {
        $minutes = Fibonacci::member($outage->failures, $maxWaitMinutes);
        $retryAt = $outage->lastFailure->modify(sprintf('+%d minutes', $minutes));

        if ($this->clock->now() < $retryAt) {
            throw ServiceUnavailableException::forOutage($host, $retryAt);
        }
    }
}
