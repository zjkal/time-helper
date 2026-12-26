---
order: 6
---

# 🎯 High Precision Timestamp

::: tip
It may be used to generate order numbers or to interface with other programming languages
:::

Millisecond, microsecond, and nanosecond methods return Unix timestamps in different units. Calculations use integer string concatenation to avoid losing low-order digits through floating-point arithmetic.

The underlying `microtime()` provides microsecond precision. Nanosecond values are microsecond values multiplied by 1000, so their last three digits are zero; this does not provide nanosecond measurement precision. Millisecond values are truncated rather than rounded up.

If a result exceeds the platform's `PHP_INT_MAX`, the method throws `OverflowException`. A 64-bit PHP runtime is recommended.

## getTimestamp()

### Unix timestamp in seconds, milliseconds, microseconds, or nanoseconds

#### Parameters

| Parameter | Description | Required |
|:---------:|:------------|:--------:|
| level | `0` seconds; `1` milliseconds; `2` microseconds; `3` nanoseconds (unit only, not measurement precision) | Optional, default `0` |

An invalid `level` throws `InvalidArgumentException`. When `level` is `0`, this is equivalent to PHP's `time()`.

#### Return Values

> Current Unix timestamp at the requested precision (integer)

#### Example code

```php
/* Gets the timestamp of the current second */
TimeHelper::getTimestamp();
// 1698762509
```

## getMilliTimestamp()

### Get millisecond timestamps

#### Parameters

> noting

#### Return Values

> The timestamp of the current millisecond level

#### Example code

```php
/* Obtain the timestamp of the current millisecond */
TimeHelper::getMilliTimestamp();
// 1698762509279
```

## getMicroTimestamp()

### Get microsecond timestamps

#### Parameters

> noting

#### Return Values

> The current microsecond timestamp

#### Example code

```php
/* Get the current microsecond timestamp */
TimeHelper::getMicroTimestamp();
// 1698762509279645
```

## getNanoTimestamp()

### Get nanosecond timestamps

#### Parameters

> noting

#### Return Values

> The current Unix timestamp in nanosecond units, with microsecond precision

#### Example code

```php
/* Obtain the current nanosecond timestamp */
TimeHelper::getNanoTimestamp();
// 1698762509279645000
```
