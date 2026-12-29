---
order: 2
---

# 📄 Changelog

> v1.2.1 Dec 29, 2026
> * Fix `Y.m` month-only strings (e.g. `'2026.05'`) being treated as timestamps; `isTimestamp()` returns `false`, consistent with `'20260101'` and strings that include a time part such as `'2026.05 10:20'`. Invalid months (e.g. `'2026.13'`) and decimal timestamp strings are still timestamps.
> * Fix flexible parsing dropping seconds on 12-hour times with seconds (e.g. `28/10/2033 3:05:09 PM`).

> v1.2.0 Dec 26, 2026
> * **Behavior change**: out-of-range dates or times (e.g. `2026-02-31`, `2026年2月3日 25点`, `24:00`, `0000-00-00`) no longer roll over; `toTimestamp()` and the methods built on it throw `InvalidArgumentException`.
> * **Behavior change**: 8-digit strings starting with `19`/`20` (e.g. `'20260101'`) are parsed as `Ymd` dates and `isTimestamp()` returns `false` for them; integers are still timestamps.
> * `timezoneFormat()` supports the same special formats as `toTimestamp()` (e.g. `2026年10月27日`) and throws `InvalidArgumentException` when parsing fails.
> * **Behavior change**: loading `ChinaHoliday` no longer changes the global default time zone to `Asia/Shanghai`; holidays are still evaluated in Beijing time. If your code relied on that side effect, call `date_default_timezone_set('Asia/Shanghai')` yourself.
> * Correct the data for the extended 2020 Spring Festival: January 31 and February 1 are days off.
> * Fix `TimeRange` boundaries staying at 01:00 and overlapping adjacent periods in time zones where daylight saving skips midnight (e.g. `America/Havana`).
> * Fix `diffMonths()` and other difference methods depending on argument order; they now always count from the earlier time, so some month-end results differ from before when the later time is passed first.
> * Fix `toFriendly()` losing one hour (possibly showing "just now") during the repeated hour at the end of daylight saving.
> * Fix `timezoneFormat()` throwing `TypeError` when `datetime` is `null`; it now means the current time.
> * Fix `secondUntilMidnight()`: it previously counted to 23:59:59 (off by one second at the last second and wrong on DST days); it now matches `TimeRange::day()['end']` (until next midnight, exclusive).
> * `getTimestamp()` throws `InvalidArgumentException` for an invalid `level` instead of silently treating it as nanoseconds.
> * Holiday docs now state coverage years 2020–2027.

> v1.1.24 Dec 26, 2026
> * Fix `toTimestamp()` mis-parsing slash dates when `m/d/Y` matches only via field overflow (e.g. `28/10/2033`); formats that trigger overflow warnings are skipped so `d/m/Y` can apply. Ambiguous values such as `03/04/2026` still prefer `m/d/Y`; when no format fits strictly, the previous overflow fallback remains (e.g. `2025年02月30日`).

> v1.1.23 Dec 25, 2026
> * Fix `beforeHour` / `afterHour` / `beforeMinute` / `afterMinute` on the night clocks go back (end of daylight saving): offsets and `$round` could be off by an hour or resolve to the wrong duplicate local time; hours and minutes now use fixed second counts, with rounding aligned to the current time zone.

> v1.1.22 Dec 25, 2026
> * Fix handling of PHP **integer** timestamps in `toTimestamp()` and `timezoneFormat()`: values before 1970 or after 2099 (e.g. results from `beforeYear()` / `afterYear()`) are no longer passed to `strtotime()` and no longer cause `TypeError`; methods such as `format()` and `diffYears()` work as expected.

> v1.1.21 Dec 23, 2026
> * Fix `toTimestamp()` using today's day when parsing month-only special formats (e.g. `2026年2月`, `2026.02 10:20`); missing fields now default to the first day of that month (time parts are kept), consistent with inputs such as `2026-02`.

> v1.1.20 Dec 23, 2026
> * Fix rounded beforeMonth/afterMonth at the end of a month

> v1.1.19 November 5, 2026
> * Sync data of 2027 China holidays

> v1.1.18 Oct 28, 2026
> * Added `TimeRange` ranges for days, weeks, months, quarters, and years, with period offsets and configurable endpoint checks. Period ranges use `[start, end)`.
> * Added `TimeHelper::parseExact()` and `isValidDate()`, while keeping the existing flexible parsing interface.
> * Fixed warnings when special date formats have no time part, zero timestamp parsing, time zone conversion for string timestamps, current-week boundaries, and friendly formatting for future dates.
> * Changed high precision timestamp calculations to use integer string concatenation. Milliseconds are truncated rather than rounded; nanosecond units do not imply nanosecond precision. Integer overflow throws an exception.
> * Updated the holiday documentation to cover 2020–2026 and describe the fallback rules for years without data.

> v1.1.17 May 18, 2026  
> * Changed the method name from secondEndToday to secondUntilMidnight and marked it as deprecated

> v1.1.16 November 4, 2025
> * Updated 2026 China holiday data

> v1.1.15 June 17, 2025
> * Fixed the bug in getting the current quarter

> v1.1.14 May 27, 2025
> * Added rounding parameters for beforeWeek and afterWeek methods

> v1.1.13 May 3, 2025
> * Added some ways to get the various parts of the time

> v1.1.12 January 23, 2025
> * Added compatibility with PHP8.4

> v1.1.11 December 17, 2024
> * Fixed a bug that could cause the wrong calculation of holiday data due to the difference in the time zone setting of the PHP runtime.

> v1.1.10 Nov 16, 2024
> * Added data on Chinese holidays for 2025

> v1.1.9 July 2, 2024
> * Added method to get the current time now()

> v1.1.8 June 6, 2024
> * Fixed a bug to get friendly time

> v1.1.7 June 1, 2024
> * Added method diffSeconds() to calculate the difference in seconds between two dates.
> * Added method diffMinutes() to calculate the difference in minutes between two dates.
> * Added method diffHours() to calculate the difference in hours between two dates.
> * Added modifyTimestamp() method to modify the specified time based on the date string.
> * Streamline the code

> v1.1.6 Apr 25, 2024
> * Added method isYesterday() to determine if it is yesterday
> * Added method isTomorrow() to determine if it is tomorrow

> v1.1.5 Feb 5, 2024
> * Streamline and optimize your code

> v1.1.4 Oct 25, 2023
> * Added data for Chinese holidays in 2024

> v1.1.3 Oct 19, 2023
> * Improved the compatibility of the toTimestamp() method and can convert time in some special formats

> v1.1.2 Sep 16, 2023
> * Added method compare() to compare two times sooner or later

> v1.1.1 Aug 15, 2023
> * Added time zone-related methods, which can convert time or timestamp in any format to the time in the specified time zone

> v1.1.0 Mar 19, 2023
> * The ChinaHoliday class has been added, which is specially used to maintain methods related to Chinese holidays
> * Added the method isWorkday() to judge whether it is a Chinese working day
> * Added the method isHoliday() to judge whether it is a Chinese holiday

> v1.0.10 Mar 13, 2023
> * Add the method isWeekday() to judge whether the specified date is a normal day
> * Add the method isWeekend() to judge whether the specified date is a weekend

> v1.0.9 Mar 8, 2023
> * Modify the toTimestamp() method to return the current timestamp instead of throwing an exception when no parameter is passed or an empty parameter is passed in
> * Added the method isLeapYear() to judge whether it is a leap year
> * Added the method daysInYear() to get the number of days in the current year
> * Added the method daysInMonth() to get the number of days in the month of the date

> v1.0.8 Feb 21, 2023
> * Added the method getWeekDay() to judge the day of the week for the specified time

> v1.0.7 Feb 8, 2023
> * Added the method format() to convert time in any format to a specified format
> * Delete the obsolete method friendly_date(), please use toFriendly() instead

> v1.0.6 Jan 27, 2023
> * fix bugs

> v1.0.5 Jan 16, 2023
> * Optimized friendly time display algorithm

> v1.0.4 Jan 8, 2023
> * Fixed the BUG of variable type

> v1.0.3 Jan 7, 2023
> * Added a method to judge whether a string is a timestamp
> * Added a method to convert a string of any time type into a timestamp
> * Added a method to obtain timestamps at the second/millisecond/microsecond/nanosecond level

> v1.0.2 Jan 5, 2023
> * Added method to return seconds for N minutes/hours

> v1.0.1 Jan 4, 2023
> * For all methods that return timestamps of N minutes/hours/days/months/years ago or later, the parameter of rounding up is added.

> v1.0.0 Aug 25, 2022
> * Separate from tp-helper's time class
