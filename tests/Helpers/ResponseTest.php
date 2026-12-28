<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Helpers;

use GuzzleHttp\Psr7\Response as GuzzleResponse;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Helpers\Response;
use StrictPhp\HttpClients\Responses\SerializableResponse;
use StrictPhp\HttpClients\Tests\ArrayCache;
use StrictPhp\HttpClients\Tests\RequestFactory;

final class ResponseTest extends TestCase
{
    public function testFromContentAcceptsResponseStringAndCallback(): void
    {
        $request = RequestFactory::createGet();
        $response = new GuzzleResponse(201);

        self::assertSame($response, Response::fromContent($response, $request));
        self::assertSame('plain', (string) Response::fromContent('plain', $request)->getBody());
        self::assertSame($response, Response::fromContent(static fn (): GuzzleResponse => $response, $request));
    }

    public function testFromContentLoadsTextFile(): void
    {
        $response = Response::fromContent(__DIR__ . '/../Clients/Mock/fixtures/RES.200.2.txt', RequestFactory::createGet());

        self::assertSame('DONE', (string) $response->getBody());
    }

    public function testRestoreReturnsCachedResponse(): void
    {
        $cache = new ArrayCache();
        $response = new GuzzleResponse(200);
        $cache->set('key', new SerializableResponse($response));

        self::assertSame($response, Response::restore($cache, 'key'));
    }

    public function testRestoreReturnsNullForMissingKey(): void
    {
        self::assertNull(Response::restore(new ArrayCache(), 'key'));
    }

    public function testRestoreDeletesInvalidValue(): void
    {
        $cache = new ArrayCache();
        $cache->set('key', 'invalid');

        self::assertNull(Response::restore($cache, 'key'));
        self::assertFalse($cache->has('key'));
    }
}
