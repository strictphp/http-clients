<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Clients\CircuitBreaker;

use StrictPhp\HttpClients\Entities\AbstractConfig;

final class CircuitBreakerConfig extends AbstractConfig
{
    /**
     * The library creates the default config without arguments.
     *
     * @param positive-int $maxWaitMinutes
     */
    public function __construct(
        public readonly bool $enabled = false,
        public readonly int $maxWaitMinutes = 60,
    ) {
    }
}
