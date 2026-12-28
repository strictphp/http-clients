<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests;

use PHPUnit\Framework\Assert;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Throwable;

final class ClientAssert
{
    public static function sendAndCatch(ClientInterface $client, RequestInterface $request): Throwable
    {
        try {
            $client->sendRequest($request);
        } catch (Throwable $throwable) {
            return $throwable;
        }

        Assert::fail('Exception was not thrown.');
    }
}
