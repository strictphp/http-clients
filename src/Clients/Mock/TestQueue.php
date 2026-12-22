<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Clients\Mock;

use StrictPhp\HttpClients\Exceptions\LogicException;
use StrictPhp\HttpClients\Helpers\Response;

/**
 * @phpstan-import-type inputType from Response
 */
final class TestQueue
{
    /**
     * @param list<inputType> $data
     */
    public function __construct(
        private array $data,
    )
    {
    }

    /**
     * @param inputType $response
     */
    public function addResponse(mixed $response): void
    {
        $this->data[] = $response;
    }

    public function isEmpty(): bool
    {
        return $this->data === [];
    }

    /**
     * @return inputType
     */
    public function first(): mixed
    {
        if ($this->data === []) {
            throw new LogicException('Queue is empty');
        }

        return array_shift($this->data);
    }
}
