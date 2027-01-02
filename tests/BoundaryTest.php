<?php

namespace zjkal\tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use zjkal\TimeHelper;
use zjkal\TimeRange;

class BoundaryTest extends TestCase
{
    public function testEmptyValuesAndZeroHaveDifferentMeanings()
    {
        foreach ([null, '', false, [], 0.0] as $value) {
            $before = time();
            $timestamp = TimeHelper::toTimestamp($value);
            $this->assertGreaterThanOrEqual($before, $timestamp);
            $this->assertLessThanOrEqual(time(), $timestamp);
        }
        $this->assertSame(0, TimeHelper::toTimestamp(0));
        $this->assertSame(0, TimeHelper::toTimestamp('0'));
        $this->assertSame(0, TimeHelper::toTimestamp('1970-01-01 00:00:00 UTC'));
    }

    public function testIntegerTimestampsOutsideTheLooseRange()
    {
        $timezone = date_default_timezone_get();
        try {
            foreach (['UTC', 'Asia/Shanghai', 'America/New_York'] as $name) {
                date_default_timezone_set($name);

                foreach (['1900-01-01', '1965-05-05', '1969-12-30', '2100-01-02', '2150-06-01'] as $date) {
                    $timestamp = strtotime($date);
                    $this->assertSame($timestamp, TimeHelper::toTimestamp($timestamp));
                    $this->assertSame($date, TimeHelper::format('Y-m-d', $timestamp));
                    $this->assertSame($date, TimeHelper::timezoneFormat($name, null, $timestamp, 'Y-m-d'));
                }

                $this->assertSame('1965-03-01', TimeHelper::format('Y-m-d', TimeHelper::beforeYear(10, '1975-03-01')));
                $this->assertSame('2105-03-01', TimeHelper::format('Y-m-d', TimeHelper::afterYear(10, '2095-03-01')));
                $this->assertSame(55, TimeHelper::diffYears(strtotime('1965-05-05'), '2020-05-05'));
            }
        } finally {
            date_default_timezone_set($timezone);
        }
    }

    public function testLooseParsingDoesNotWarnAndKeepsCompatibility()
    {
        set_error_handler(function ($severity, $message) {
            throw new \ErrorException($message, 0, $severity);
        });
        try {
            $this->assertSame(strtotime('2026-10-27'), TimeHelper::toTimestamp('2026年10月27日'));
            $this->assertSame(strtotime('2026-10-27 12:30:00'), TimeHelper::toTimestamp('2026年10月27日 12点30分'));
            $this->expectException(InvalidArgumentException::class);
            TimeHelper::toTimestamp('bad-date');
        } finally {
            restore_error_handler();
        }
    }

    public function testMonthOnlyDateStartsOnFirstDayOfMonth()
    {
        $this->assertSame(strtotime('2026-02-01'), TimeHelper::toTimestamp('2026年2月'));
        $this->assertSame(strtotime('2026-02-01'), TimeHelper::toTimestamp('2026年02月'));
        $this->assertSame(strtotime('2026-02-01 10:20:00'), TimeHelper::toTimestamp('2026年2月 10:20'));
        $this->assertSame(strtotime('2026-02-01 10:20:00'), TimeHelper::toTimestamp('2026.02 10:20'));
    }

    public function testEpochAndTimezoneStringTimestamp()
    {
        $this->assertTrue(TimeHelper::isTimestamp(0));
        $this->assertTrue(TimeHelper::isTimestamp('0'));
        $this->assertFalse(TimeHelper::isTimestamp(null));
        $this->assertSame(0, TimeHelper::toTimestamp('0'));
        $this->assertSame(0, TimeHelper::toTimestamp('1970-01-01 00:00:00 UTC'));
        $this->assertSame('1970-01-01 00:00:00', TimeHelper::timezoneFormat('UTC', null, 0));
        $this->assertSame('2023-09-01 12:00:00', TimeHelper::timezoneFormat('Asia/Shanghai', null, '1693540800'));
    }

    public function testZeroTimestampInDifferentTimezones()
    {
        $zone = date_default_timezone_get();
        try {
            foreach (['UTC', 'America/Los_Angeles', 'Asia/Shanghai'] as $timezone) {
                date_default_timezone_set($timezone);
                foreach ([0, '0'] as $zero) {
                    $this->assertTrue(TimeHelper::isTimestamp($zero));
                    $this->assertSame(0, TimeHelper::toTimestamp($zero));
                    $this->assertSame('1970-01-01 00:00:00', TimeHelper::timezoneFormat('UTC', null, $zero));
                }
                $range = TimeRange::day(0);
                $this->assertTrue(TimeRange::contains(0, $range['start'], $range['end']));
            }
        } finally {
            date_default_timezone_set($zone);
        }
    }

    public function testFriendlyDirections()
    {
        // 留足秒数余量，跨秒运行仍处于同一个小时数。
        $this->assertSame('2小时后', TimeHelper::toFriendly(time() + 7500));
        $this->assertSame('in 2 hours', TimeHelper::toFriendly(time() + 7500, 'en'));
        $this->assertSame('2小时前', TimeHelper::toFriendly(time() - 7500));
        $this->assertSame('2 hours ago', TimeHelper::toFriendly(time() - 7500, 'en'));
    }

    public function testFriendlyMonths()
    {
        // 任意连续 100 天都满 3 个月、不满 4 个月，结果与运行日期无关。
        $seconds = 100 * 86400;
        $this->assertSame('3个月前', TimeHelper::toFriendly(time() - $seconds));
        $this->assertSame('3个月后', TimeHelper::toFriendly(time() + $seconds));
        $this->assertSame('3 months ago', TimeHelper::toFriendly(time() - $seconds, 'en'));
        $this->assertSame('in 3 months', TimeHelper::toFriendly(time() + $seconds, 'en'));
    }

    public function testThisWeekExcludesNextMonday()
    {
        $range = TimeRange::week();
        $this->assertTrue(TimeHelper::isThisWeek($range['start']));
        $this->assertTrue(TimeHelper::isThisWeek($range['end'] - 1));
        $this->assertFalse(TimeHelper::isThisWeek($range['end']));
    }

    public function testSecondUntilMidnightMatchesNaturalDayEnd()
    {
        $now = time();
        $day = TimeRange::day($now);
        $remaining = TimeHelper::secondUntilMidnight();
        $this->assertSame($day['end'] - $now, $remaining);
        $this->assertGreaterThanOrEqual(0, $remaining);
        $this->assertLessThanOrEqual($day['end'] - $day['start'], $remaining);
    }

    public function testHighPrecisionTimestamps()
    {
        if (PHP_INT_SIZE < 8) {
            $this->expectException(\OverflowException::class);
            TimeHelper::getNanoTimestamp();
            return;
        }
        foreach ([1 => 1000, 2 => 1000000, 3 => 1000000000] as $level => $scale) {
            $before = time();
            $value = TimeHelper::getTimestamp($level);
            $this->assertGreaterThanOrEqual($before * $scale, $value);
            $this->assertLessThan((time() + 1) * $scale, $value);
            if ($level === 3) {
                $this->assertSame(0, $value % 1000);
            }
        }
        foreach (['getMilliTimestamp' => 1000, 'getMicroTimestamp' => 1000000, 'getNanoTimestamp' => 1000000000] as $method => $scale) {
            $before = time();
            $value = TimeHelper::$method();
            $this->assertGreaterThanOrEqual($before * $scale, $value, $method);
            $this->assertLessThan((time() + 1) * $scale, $value, $method);
        }
    }

    public function testGetTimestampRejectsInvalidLevel()
    {
        $this->expectException(InvalidArgumentException::class);
        TimeHelper::getTimestamp(4);
    }

    public function testTimezoneFormatTreatsNullAsNow(): void
    {
        $before = gmdate('Y-m-d H:i:s');
        $now = TimeHelper::timezoneFormat('UTC', null, null);
        $this->assertGreaterThanOrEqual($before, $now);
        $this->assertLessThanOrEqual(gmdate('Y-m-d H:i:s'), $now);
    }

    public function testDiffDoesNotDependOnArgumentOrder(): void
    {
        foreach ([['2023-01-31', '2023-03-01'], ['2024-02-29', '2025-03-01'], ['2024-02-29', '2024-03-31']] as [$a, $b]) {
            $this->assertSame(TimeHelper::diffMonths($a, $b), TimeHelper::diffMonths($b, $a), "$a $b");
            $this->assertSame(TimeHelper::diffYears($a, $b), TimeHelper::diffYears($b, $a), "$a $b");
            $this->assertSame(TimeHelper::diffDays($a, $b), TimeHelper::diffDays($b, $a), "$a $b");
        }
    }

    public function testDateDiffKeepsRepeatedHour(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('America/New_York');
        try {
            // 两个时刻的本地时间都是 01:30，实际相差 1 小时
            $first = strtotime('2026-11-01 05:30:00 UTC');
            $diff = \Closure::bind(function (int $a, int $b) {
                return self::getDateDiff($a, $b);
            }, null, TimeHelper::class);
            $this->assertSame(1, $diff($first, $first + 3600)->h);
            $this->assertSame(0, $diff($first, $first + 3600)->invert);
            $this->assertSame(1, $diff($first + 3600, $first)->invert);
        } finally {
            date_default_timezone_set($zone);
        }
    }

    public function testDayFirstDatesAreNotReadAsMonthFirst(): void
    {
        $this->assertSame(strtotime('2033-10-28'), TimeHelper::toTimestamp('28/10/2033'));
        $this->assertSame(strtotime('2026-04-13 20:37:00'), TimeHelper::toTimestamp('13/4/2026 20:37'));
        $this->assertSame(strtotime('2026-04-13 20:37:00'), TimeHelper::toTimestamp('13/04/2026 8:37 pm'));
        $this->assertSame(strtotime('2026-04-13 20:00:00'), TimeHelper::toTimestamp('13/04/2026 20点'));
        // 两种写法都成立时仍按 m/d/Y 解析
        $this->assertSame(strtotime('2026-03-04'), TimeHelper::toTimestamp('03/04/2026'));
    }

    public function testOverflowDatesAreRejected(): void
    {
        $values = [
            '2026-02-31', '02/30/2026', '13/13/2026', '2026-13-01', '0000-00-00 00:00:00', '2026-01-01 24:00',
            '2025年02月30日', '2026年13月40日', '2026年2月3日 25点', '20260230', '20261340',
        ];
        foreach ($values as $value) {
            try {
                TimeHelper::toTimestamp($value);
                $this->fail("$value should be rejected");
            } catch (InvalidArgumentException $e) {
                $this->assertFalse(TimeHelper::isTimestamp($value), $value);
            }
        }
    }

    public function testCompactDateString(): void
    {
        $this->assertSame(strtotime('2026-01-01'), TimeHelper::toTimestamp('20260101'));
        $this->assertSame('2026-01-01 00:00:00', TimeHelper::timezoneFormat('UTC', 'UTC', '20260101'));
        $this->assertFalse(TimeHelper::isTimestamp('20260101'));
        // 整数仍是时间戳
        $this->assertTrue(TimeHelper::isTimestamp(20260101));
        $this->assertSame(20260101, TimeHelper::toTimestamp(20260101));
    }

    public function testYearMonthStringWithDot(): void
    {
        foreach (['2026.05', '2026.5'] as $value) {
            $this->assertFalse(TimeHelper::isTimestamp($value));
            $this->assertSame(strtotime('2026-05-01'), TimeHelper::toTimestamp($value));
        }
        $this->assertSame('2026-12-01', TimeHelper::timezoneFormat('UTC', 'UTC', '2026.12', 'Y-m-d'));
        // 不是年月的小数仍是时间戳
        $this->assertTrue(TimeHelper::isTimestamp('2026.13'));
        $this->assertTrue(TimeHelper::isTimestamp('1767225600.05'));
    }

    public function testTwelveHourTimeKeepsSeconds(): void
    {
        $expected = strtotime('2033-10-28 15:05:09');
        $this->assertSame($expected, TimeHelper::toTimestamp('28/10/2033 3:05:09 PM'));
        $this->assertSame($expected, TimeHelper::toTimestamp('2033年10月28日 03:05:09 pm'));
        $this->assertSame($expected - 9, TimeHelper::toTimestamp('28/10/2033 3:05 PM'));
    }

    public function testTimezoneFormatSupportsSpecialFormats(): void
    {
        $zone = date_default_timezone_get();
        $this->assertSame('2026-10-26 16:00:00', TimeHelper::timezoneFormat('UTC', 'Asia/Shanghai', '2026年10月27日'));
        $this->assertSame('2026-10-27 04:30:00', TimeHelper::timezoneFormat('UTC', 'Asia/Shanghai', '2026年10月27日 12点30分'));
        $this->assertSame('2033-10-27 16:00:00', TimeHelper::timezoneFormat('UTC', '+08:00', '28/10/2033'));
        $this->assertSame($zone, date_default_timezone_get());

        $this->expectException(InvalidArgumentException::class);
        TimeHelper::timezoneFormat('UTC', null, '2026-02-31');
    }
}
