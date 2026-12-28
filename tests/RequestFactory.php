<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests;

use GuzzleHttp\Psr7\Request;
use Psr\Http\Message\RequestInterface;

final class RequestFactory
{
    public static function createGet(): RequestInterface
    {
        return new Request('GET', 'https://example.com/');
    }
}
