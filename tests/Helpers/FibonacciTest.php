<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Helpers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Helpers\Fibonacci;

final class FibonacciTest extends TestCase
{
    /**
     * @return array<string, array{positive-int, positive-int, positive-int}>
     */
    public static function provideMember(): array
    {
        return [
            'first' => [1, 1, 60],
            'second' => [2, 2, 60],
            'third' => [3, 3, 60],
            'ninth' => [55, 9, 60],
            'limited' => [60, 10, 60],
            'huge position does not overflow' => [60, PHP_INT_MAX, 60],
            'limit lower than first members' => [2, 3, 2],
        ];
    }

    /**
     * @param positive-int $expected
     * @param positive-int $position
     * @param positive-int $max
     */
    #[DataProvider('provideMember')]
    public function testMember(int $expected, int $position, int $max): void
    {
        self::assertSame($expected, Fibonacci::member($position, $max));
    }
}
