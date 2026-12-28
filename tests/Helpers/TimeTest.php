<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Helpers;

use DateInterval;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Helpers\Time;

final class TimeTest extends TestCase
{
    public function testMilliIsThousandTimesSeconds(): void
    {
        $seconds = Time::seconds();

        self::assertEqualsWithDelta($seconds * 1000, Time::milli(), 100);
    }

    public function testSleepWaitsGivenMilliseconds(): void
    {
        $start = Time::milli();
        Time::sleep(20);

        self::assertGreaterThanOrEqual(15, Time::milli() - $start);
    }

    public function testSleepIgnoresNonPositiveValue(): void
    {
        $start = Time::milli();
        Time::sleep(-1000);

        self::assertLessThan(500, Time::milli() - $start);
    }

    public function testTtlToSeconds(): void
    {
        self::assertSame(3600, Time::ttlToSeconds(new DateInterval('PT1H')));
        self::assertSame(60, Time::ttlToSeconds(60));
        self::assertNull(Time::ttlToSeconds(null));
    }

    public function testMatchTime(): void
    {
        self::assertTrue(Time::matchTime('8:00'));
        self::assertTrue(Time::matchTime('23:59:59'));
        self::assertFalse(Time::matchTime('+1 hour'));
    }
}
