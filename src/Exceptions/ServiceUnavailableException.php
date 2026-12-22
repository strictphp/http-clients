<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Exceptions;

use DateTimeImmutable;
use Psr\Http\Client\ClientExceptionInterface;

final class ServiceUnavailableException extends RuntimeException implements ClientExceptionInterface
{
    public static function forOutage(string $host, DateTimeImmutable $retryAt): self
    {
        return new self(
            sprintf('Service "%s" is down, next attempt at %s.', $host, $retryAt->format('Y-m-d H:i:s P')),
        );
    }
}
