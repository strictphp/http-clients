<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Helpers;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Helpers\Headers;

final class HeadersTest extends TestCase
{
    public function testHeadersAreFormattedAndBearerIsMasked(): void
    {
        $lines = iterator_to_array(Headers::toIterable([
            'Accept' => ['text/html', 'application/json'],
            'X-Bearer-Token' => ['secret-token-123456789'],
        ]), false);

        self::assertSame([
            'Accept: text/html, application/json',
            'X-Bearer-Token: secret-token..........',
        ], $lines);
    }
}
