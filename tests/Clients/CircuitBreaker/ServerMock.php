<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\CircuitBreaker;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class ServerMock implements ClientInterface
{
    public int $calls = 0;
    public bool $isDown = true;

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        ++$this->calls;

        if ($this->isDown) {
            throw new ConnectException('Connection timed out', $request);
        }

        return new Response(200);
    }
}
