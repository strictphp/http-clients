<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Entities;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Clients\Store\StoreConfig;

final class AbstractConfigTest extends TestCase
{
    public function testConfigIsRestoredFromVarExport(): void
    {
        $config = new StoreConfig(true, false, false, true);

        $restored = eval('return ' . var_export($config, true) . ';');

        self::assertEquals($config, $restored);
    }
}
