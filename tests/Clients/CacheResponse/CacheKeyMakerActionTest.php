<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\CacheResponse;

use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Clients\CacheResponse\Actions\CacheKeyMakerAction;

final class CacheKeyMakerActionTest extends TestCase
{
    public function testKeyStartsWithHost(): void
    {
        $key = (new CacheKeyMakerAction())->execute(new Request('GET', 'https://example.com/path'));

        self::assertMatchesRegularExpression('~^example\.com/[0-9a-f]{40}$~', $key);
    }

    public function testCustomHeadersDoNotChangeKey(): void
    {
        $action = new CacheKeyMakerAction();

        self::assertSame(
            $action->execute(new Request('GET', 'https://example.com/', [
                'Accept' => 'application/json',
            ])),
            $action->execute(new Request('GET', 'https://example.com/', [
                'Accept' => 'application/json',
                'X-Request-Id' => 'abc',
            ])),
        );
    }

    public function testOtherHeadersChangeKey(): void
    {
        $action = new CacheKeyMakerAction();

        self::assertNotSame(
            $action->execute(new Request('GET', 'https://example.com/', [
                'Accept' => 'application/json',
            ])),
            $action->execute(new Request('GET', 'https://example.com/', [
                'Accept' => 'text/html',
            ])),
        );
    }
}
