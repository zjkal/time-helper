---
order: 7
---

# ♻️ Conversion

These methods keep their existing flexible parsing. To reject invalid dates or require an exact input format, see [Strict Date Parsing](./strict-parsing.md).
`toTimestamp(0)` and `toTimestamp('0')` return the Unix epoch timestamp `0`; `null` and an empty string still mean the current time.

Month-only flexible inputs (e.g. `2026年2月`, `2026.02 10:20`) fill in the missing day as the **first day of that month**, consistent with forms such as `2026-02` (since **v1.1.21**; earlier releases incorrectly used today's day).

PHP **`int`** arguments are always treated as Unix timestamps, including values before 1970 or after 2099 (since **v1.1.22**). They are not passed to `strtotime()`. `isTimestamp()` still only recognizes numeric values within the loose 1970–2099 range, to tell timestamp-like numeric strings apart from date strings.

Since **v1.2.0**:

- Out-of-range dates or times (e.g. `2026-02-31`, `25点`, `24:00`) no longer roll over and throw `InvalidArgumentException`.
- 8-digit strings starting with `19`/`20` are parsed as `Ymd` dates (e.g. `'20260101'`); integers are still timestamps.

Since **v1.2.1**:

- `Y.m` strings with a `19`/`20` year prefix (e.g. `'2026.05'`, `'2026.5'`) parse as the first day of that month and `isTimestamp()` returns `false`; invalid months and decimal timestamp strings are still timestamps.
- 12-hour times with seconds (e.g. `3:05:09 PM`, `03:05:09 pm`) keep seconds under flexible parsing.

::: tip
It is used to convert crawlers crawling web pages or third-party programs to connect with different time formats
:::

## format()

### Convert any format time to the specified format

#### Parameters

| Parameter |                            Introduction                            |                Require                 |
|:---------:|:------------------------------------------------------------------:|:--------------------------------------:|
|  format   | The date format is the same as that of the system function date(). |    Optional, default is Y-m-d H:i:s    |
| datetime  |                Any type of string time or timestamp                | Optional, defaults to the current time |

#### Return Values

> Specifies the format of the time string

#### Example code

```php
/* Convert the following dates to a date format commonly used in China */
TimeHelper::format('Y-m-d H:i:s','May 3, 2022 12:01:33');
// 2022-03-03 12:01:33

/* Convert timestamps to date formats commonly used in the West */
TimeHelper::format('F j, Y, g:i a',1698762509);
// October 31, 2023, 10:28 pm
```

## isTimestamp()

### Determines whether a string or number is a timestamp

#### Parameters

| Parameter |           Introduction            | Require  |
|:---------:|:---------------------------------:|:--------:|
| timestamp | The string or number to be judged | required |

#### Return Values

> 'true' if it's a timestamp, 'false' if it's otherwise

#### Example code

```php
/* Check whether the following strings are timestamps */
TimeHelper::isTimestamp('1646360133');
// true

/* Determine whether the following numbers are timestamps */
TimeHelper::isTimestamp(164636013);
// false

/* A Ymd string is a date, not a timestamp */
TimeHelper::isTimestamp('20260101');
// false

/* A Y.m year-month string is also a date, not a timestamp */
TimeHelper::isTimestamp('2026.05');
// false
```

## toTimestamp()

### Arbitrary format time is converted to a timestamp

#### Parameters

| Parameter |             Introduction             |                Require                 |
|:---------:|:------------------------------------:|:--------------------------------------:|
| datetime  | Any type of string time or timestamp | Optional, defaults to the current time |

#### Return Values

> The timestamp after the conversion

#### Example code

```php
/* Convert the following dates to timestamps */
TimeHelper::toTimestamp('Apr 11, 2020');
// 1586534400

/* Convert irregular dates to timestamps */
TimeHelper::toTimestamp('2023年9月 5点');
// 1693515600

/* Month-only input uses the first day of that month */
TimeHelper::toTimestamp('2026年2月');
// same as strtotime('2026-02-01')

/* 8-digit Ymd string */
TimeHelper::toTimestamp('20260101');
// same as strtotime('2026-01-01')

/* Y.m year-month string */
TimeHelper::toTimestamp('2026.05');
// same as strtotime('2026-05-01')

/* 12-hour time with seconds */
TimeHelper::toTimestamp('28/10/2033 3:05:09 PM');
// same as strtotime('2033-10-28 15:05:09')

/* Out-of-range date */
TimeHelper::toTimestamp('2026-02-31');
// throws InvalidArgumentException

/* Slash dates: d/m/Y when m/d/Y would overflow (day > 12) */
TimeHelper::toTimestamp('28/10/2033');
// same as strtotime('2033-10-28')

/* Slash dates: m/d/Y still wins when both interpretations fit */
TimeHelper::toTimestamp('03/04/2026');
// same as strtotime('2026-03-04')

/* Integer timestamps outside the loose range (e.g. from beforeYear) */
TimeHelper::format('Y-m-d', TimeHelper::beforeYear(10, '1975-03-01'));
// 1965-03-01

TimeHelper::diffYears(strtotime('1965-05-05'), '2020-05-05');
// 55
```

## modifyTimestamp()

### Modify the specified time based on the date string

#### Parameters

| Parameter |             Introduction             |                Require                 |
|:---------:|:------------------------------------:|:--------------------------------------:|
| modifier  |       Date modification string       |                Required                |
| datetime  | Any type of string time or timestamp | Optional, defaults to the current time |

#### Return Values

> Modified date and time stamp

#### Example code

```php
/* Add one day to the specified date */
TimeHelper::modifyTimestamp('+1 day', '2023-9-1 12:00:00');
// 1693627200
```

## now()

### Get the current time

#### Parameters

| Parameter |                            Introduction                            |             Require              |
|:---------:|:------------------------------------------------------------------:|:--------------------------------:|
|  format   | The date format is the same as that of the system function date(). | Optional, default is Y-m-d H:i:s |

#### Return Values

> Specifies the current time of the format

#### Example code

```php
/* `Get the current time` */
TimeHelper::now();
// 2024年7月2日 10:01:33

/* Gets the current time in the specified format */
TimeHelper::now('M d, Y H:i:s');
// July 2, 2024 10:01:33
```
