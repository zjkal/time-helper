<br/>
<p align="center">
    <img src="docs/src/.vuepress/public/assets/image/logo.svg" alt="TimeHelper" width="180" />
    <br/>
    <br/>
    <a href="https://github.com/zjkal/time-helper/blob/main/README.md" target="_blank">中文</a> | English
</p>
<p align="center">
    <a href="https://github.com/zjkal/time-helper/blob/main/LICENSE" target="_blank">
        <img src="https://poser.pugx.org/zjkal/time-helper/license" alt="License">
    </a>
    <a href="https://github.com/zjkal/time-helper" target="_blank">
        <img src="https://poser.pugx.org/zjkal/time-helper/require/php" alt="PHP Version Require">
    </a>
    <a href="https://github.com/zjkal/time-helper" target="_blank">
        <img src="https://poser.pugx.org/zjkal/time-helper/v" alt="Latest Stable Version">
    </a>
    <a href="https://packagist.org/packages/zjkal/time-helper" target="_blank">
        <img src="https://poser.pugx.org/zjkal/time-helper/downloads" alt="Total Downloads">
    </a>
    <a href="https://github.com/zjkal/time-helper" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/zjkal/time-helper/.github/workflows/composer.yml?branch=main" alt="GitHub Workflow Status">
    </a>
</p>

`TimeHelper` is a simple and easy-to-use `PHP date and time helper library` that can quickly implement common date and time operations, such as getting seconds of a specified time, getting friendly time formats, judging time ranges, calculating time differences, returning timestamps N hours/days/weeks/months/years before or after, etc.

## 🧩 Features

- Simple and easy to use: No dependencies, `ready to use`
- Simplify complexity: All methods can accept `any type of date and time format` or `timestamp`
- Fast and efficient: All operations can be completed with just `one static method`

## 🎁 Examples

```php
//Check if the specified date is a Chinese workday
ChinaHoliday::isWorkday('2023-01-23');

//Check if the specified date is a Chinese holiday
ChinaHoliday::isHoliday(1646360133);

//Return friendly time format, such as: just now, N seconds ago, N minutes ago, N hours ago, etc.
TimeHelper::toFriendly('2022-3-2 10:15:33');
//Return friendly time format (English)
TimeHelper::toFriendly(1646186290, 'en');

//Check if the date is today
TimeHelper::isToday('2020-4-10 23:01:11');

//Check if the date is a weekday (Monday to Friday)
TimeHelper::isWeekday('2023-03-08');

//Calculate the number of days between two dates
TimeHelper::diffDays('2022-4-10 23:01:11','Apr 11, 2020');

//Return timestamp of 15 days ago at 0:00
TimeHelper::beforeDay(15,null,true);

//Return timestamp of 15 days later
TimeHelper::afterDay(15);

//Return timestamp of 5 months later
TimeHelper::afterMonth(5);

//Convert any format time to specified format
TimeHelper::format('Y-m-d H:i:s','May 3, 2022');

//Convert any time type string to timestamp
TimeHelper::toTimestamp('Apr 11, 2020');

//Get current time
TimeHelper::now();

//Get this month's start and end timestamps, including the start and excluding the end
$range = TimeRange::month();

//Get last month's start and end timestamps
TimeRange::month(null, -1);

//Check if the time is within the specified range
TimeRange::contains('2026-10-27', '2026-10-01', '2026-11-01');

//Check if the date is valid
TimeHelper::isValidDate('2026-02-31'); // false

//Parse the date using the specified format
TimeHelper::parseExact('03/04/2026', 'd/m/Y'); // April 3, 2026
```
For more usage, please refer to [Documentation](https://time-helper-docs.vercel.app/en/)

## 🚀 Installation

Import the library via Composer

```bash
composer require zjkal/time-helper
```

## 🌈 Documentation

View [Documentation](https://time-helper-docs.vercel.app/en/)

## 📃 Changelog

**v1.1.22** (2026-12-25)

- Fix PHP integer timestamps in `toTimestamp()` / `timezoneFormat()`: values before 1970 or after 2099 (e.g. from `beforeYear()`) no longer cause `TypeError` and work with `format()`, `diffYears()`, and similar methods.

**v1.1.21** (2026-12-23)

- Fix `toTimestamp()` for month-only special formats (e.g. `2026年2月`, `2026.02 10:20`): the day is no longer taken from today's date; it defaults to the first day of the month, matching behavior such as `2026-02`.

View the full [Changelog](https://time-helper-docs.vercel.app/en/appendices/chang-log.html)

## 😎 Developers

<!-- readme: contributors -start -->
<table>
	<tbody>
		<tr>
            <td align="center">
                <a href="https://github.com/zjkal">
                    <img src="https://avatars.githubusercontent.com/u/15082976?v=4" width="100;" alt="zjkal"/>
                    <br />
                    <sub><b>zjkal</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/shaurya703">
                    <img src="https://avatars.githubusercontent.com/u/153742516?v=4" width="100;" alt="shaurya703"/>
                    <br />
                    <sub><b>Shaurya Kesarwani</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/miss-sugar">
                    <img src="https://avatars.githubusercontent.com/u/121731951?v=4" width="100;" alt="miss-sugar"/>
                    <br />
                    <sub><b>miss-sugar</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/iuyes">
                    <img src="https://avatars.githubusercontent.com/u/2977219?v=4" width="100;" alt="iuyes"/>
                    <br />
                    <sub><b>李云龙</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/dkoin">
                    <img src="https://avatars.githubusercontent.com/u/5207234?v=4" width="100;" alt="dkoin"/>
                    <br />
                    <sub><b>dkoin</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/ageChen">
                    <img src="https://avatars.githubusercontent.com/u/71121939?v=4" width="100;" alt="ageChen"/>
                    <br />
                    <sub><b>ageChen</b></sub>
                </a>
            </td>
		</tr>
		<tr>
            <td align="center">
                <a href="https://github.com/ardazeybek-dev">
                    <img src="https://avatars.githubusercontent.com/u/179981861?v=4" width="100;" alt="ardazeybek-dev"/>
                    <br />
                    <sub><b>Arda Zeybek</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/zookao">
                    <img src="https://avatars.githubusercontent.com/u/7577176?v=4" width="100;" alt="zookao"/>
                    <br />
                    <sub><b>caozongchao</b></sub>
                </a>
            </td>
            <td align="center">
                <a href="https://github.com/wolf-leo">
                    <img src="https://avatars.githubusercontent.com/u/37436228?v=4" width="100;" alt="wolf-leo"/>
                    <br />
                    <sub><b>wolfcode</b></sub>
                </a>
            </td>
		</tr>
	</tbody>
</table>
<!-- readme: contributors -end -->

## ❤️ Sponsor

Many thanks to Jetbrains for providing me with an IDE open source license, allowing me to complete this project and other open source projects.

[![](https://resources.jetbrains.com/storage/products/company/brand/logos/jb_beam.svg)](https://www.jetbrains.com/)

## 📖 License

TimeHelper follows the [MIT License](https://github.com/zjkal/time-helper/blob/main/LICENSE), which means you can freely use TimeHelper in your projects without any authorization.
