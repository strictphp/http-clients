<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Cache\LogCache;

use Psr\Log\AbstractLogger;
use Stringable;

final class LoggerMock extends AbstractLogger
{
    /**
     * @var list<array{message: string, context: array<mixed>}>
     */
    public array $records = [];

    /**
     * @param array<mixed> $context
     */
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'message' => (string) $message,
            'context' => $context,
        ];
    }
}
