<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Helpers;

final class Fibonacci
{
    /**
     * The n-th member of the sequence 1, 2, 3, 5, 8, ... limited by $max, so it never overflows.
     *
     * @param positive-int $position
     * @param positive-int $max
     *
     * @return positive-int
     */
    public static function member(int $position, int $max): int
    {
        $current = 1;
        $next = 2;
        for ($i = 1; $i < $position; ++$i) {
            if ($current >= $max) {
                break;
            }

            [$current, $next] = [$next, $current + $next];
        }

        return min($current, $max);
    }
}
