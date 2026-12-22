<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Clients\CircuitBreaker;

use DateTimeImmutable;

final readonly class Outage
{
    /**
     * @param positive-int $failures
     */
    public function __construct(
        public int $failures,
        public DateTimeImmutable $lastFailure,
    ) {
    }
}
