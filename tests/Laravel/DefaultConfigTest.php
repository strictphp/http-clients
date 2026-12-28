<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Laravel;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Laravel\HttpClientsServiceProvider;

final class DefaultConfigTest extends TestCase
{
    public function testDefaultConfigIsEmptyAndStoresIntoHttpDirectory(): void
    {
        $config = require __DIR__ . '/../../src/Laravel/strictphp.http-clients.php';

        self::assertSame([
            HttpClientsServiceProvider::KeyConfig => [],
            HttpClientsServiceProvider::KeyFactories => [],
            HttpClientsServiceProvider::KeyStorage => 'http/',
        ], $config);
    }
}
