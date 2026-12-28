<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Iterators;

use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Iterators\ReverseIterator;

final class ReverseIteratorTest extends TestCase
{
    public function testIteratesFromLastToFirstWithKeys(): void
    {
        $iterator = new ReverseIterator([
            'a' => 1,
            'b' => 2,
            'c' => 3,
        ]);

        self::assertSame([
            'c' => 3,
            'b' => 2,
            'a' => 1,
        ], iterator_to_array($iterator));
    }

    public function testEmptyArray(): void
    {
        self::assertSame([], iterator_to_array(new ReverseIterator([])));
    }
}
