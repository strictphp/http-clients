<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\Event;

use Exception;
use Psr\Http\Message\ResponseInterface;
use StrictPhp\HttpClients\Clients\Event\Exceptions\SuccessRequestEventExceptionInterface;

final class SuccessResponseException extends Exception implements SuccessRequestEventExceptionInterface
{
    private function __construct(
        private readonly ResponseInterface $response,
    ) {
        parent::__construct(sprintf('Response with status %d is handled like exception.', $response->getStatusCode()));
    }

    public static function forResponse(ResponseInterface $response): self
    {
        return new self($response);
    }

    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }
}
