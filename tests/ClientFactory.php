<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use StrictPhp\HttpClients\Clients\Mock\TestQueue;
use StrictPhp\HttpClients\Helpers\Response as ResponseHelper;

/**
 * @phpstan-import-type inputType from ResponseHelper
 */
final class ClientFactory
{
    /**
     * @param inputType|list<inputType>|TestQueue $content
     */
    public static function createMock(mixed $content): ClientInterface
    {
        return new MockClient($content);
    }

    public static function createMockOkThenCreated(): ClientInterface
    {
        return self::createMock([new Response(200), new Response(201)]);
    }
}
