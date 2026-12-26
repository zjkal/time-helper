<?php

namespace zjkal\tests;
date_default_timezone_set('Asia/Shanghai');

use PHPUnit\Framework\TestCase;
use zjkal\ChinaHoliday;

class ChinaHolidayTest extends TestCase
{

    public function testIsWorkday()
    {
        $this->assertFalse(ChinaHoliday::isWorkday('2025-01-01 00:00:00'));
    }

    public function testIsHoliday()
    {
        $this->assertTrue(ChinaHoliday::isHoliday('1735660800'));
    }

    public function testExtendedSpringFestivalOf2020()
    {
        $this->assertTrue(ChinaHoliday::isHoliday('2020-01-31'));
        $this->assertTrue(ChinaHoliday::isHoliday('2020-02-01'));
        $this->assertTrue(ChinaHoliday::isWorkday('2020-02-03'));
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testKeepsCallerTimezone()
    {
        date_default_timezone_set('UTC');
        // 北京时间元旦零点，此时 UTC 仍是 2024-12-31
        $this->assertTrue(ChinaHoliday::isHoliday(1735660800));
        $this->assertSame('UTC', date_default_timezone_get());
    }
}
