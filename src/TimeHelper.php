<?php

declare(strict_types=1);

namespace zjkal;

use DateTime;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

/**
 * 最方便的PHP时间助手类, 所有方法都可以传入任意类型的时间日期格式或者时间戳
 * Class TimeHelper
 * @package zjkal
 */
class TimeHelper
{
    //常见的特殊日期格式
    private static $date_formats = [
        'Y-m-d',
        'm/d/Y',
        'd.m.Y',
        'm.d.y',
        'd/m/Y',
        'Y年m月d日',
        'Y年m月',
        'Y年m月d号',
        'Y/m/d',
        'Y.m.d',
        'Y.m',
        'F d, Y',
        'M d, Y',
        'F j, Y',
        'M j, Y',
        'F jS, Y',
        'M jS, Y'
    ];
    //常见的特殊时间格式
    private static $time_formats = ['H', 'H:i', 'H:i:s', 'H点', 'H点i分', 'H点i分s秒', 'H时', 'H时i分', 'H时i分s秒', 'g:i a', 'h:i a'];

    /**
     * 判断是否为时间戳格式
     * @param int|string $timestamp 要判断的字符串
     * @return bool 如果是时间戳返回True,否则返回False
     */
    public static function isTimestamp($timestamp): bool
    {
        // Unix 起点是绝对时刻，不能因默认时区位于 UTC 以西而排除 0。
        $start = min(0, strtotime('1970-01-01 00:00:00'));
        $end = strtotime('2099-12-31 23:59:59');
        //判断是否为时间戳
        if (is_numeric($timestamp) && $timestamp <= $end && $timestamp >= $start) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * 将任意时间类型的参数转为时间戳
     * 请注意 m/d/y 或 d-m-y 格式的日期：分隔符为斜线（/）时，在月/日（m/d/Y）与日/月（d/m/Y）均可成立的情况下优先美洲 m/d/y；
     * 若按 m/d/Y 解析会触发 PHP 字段越界进位（如 28/10/2033），则跳过该格式并尝试 d/m/Y。分隔符为横杠（-）或点（.）时仍按欧洲 d-m-y 处理。
     * 为避免歧义，请尽可能使用 YYYY-MM-DD，或对本库的 parseExact() / date_create_from_format() 指定格式。
     * @param int|string $datetime 要转换为时间戳的字符串或数字,如果为空则返回当前时间戳
     * @return int 时间戳
     */
    public static function toTimestamp($datetime = null): int
    {
        // empty() 也会命中 0 和 '0'；将有效的零时间戳排除，其他空值保留原行为。
        if (empty($datetime) && $datetime !== 0 && $datetime !== '0') {
            return time();
        }

        // 整数一定是时间戳；1970 年以前或 2099 年以后的结果(如 beforeYear() 的返回值)也要能回传。
        if (is_int($datetime)) {
            return $datetime;
        }

        $start = min(0, strtotime('1970-01-01 00:00:00'));
        $end = strtotime('2099-12-31 23:59:59');
        //判断是否为时间戳
        if (is_numeric($datetime) && $datetime <= $end && $datetime >= $start) {
            return intval($datetime);
        } else {
            $timestamp = strtotime($datetime);
            // strtotime() 成功时也可能返回 0，只有 false 表示解析失败。
            if ($timestamp !== false) {
                return $timestamp;
            } else {
                /* 尝试处理特殊的日期格式 */
                [$date, $time] = array_pad(explode(' ', $datetime, 2), 2, '');
                if ($date) {
                    //获取时间的格式
                    $time_format_str = '';
                    if ($time) {
                        foreach (self::$time_formats as $time_format) {
                            if (date_create_from_format($time_format, $time) !== false) {
                                $time_format_str = $time_format;
                                break;
                            }
                        }
                    }
                    $overflowed = null;
                    foreach (self::$date_formats as $date_format) {
                        //获取日期的格式
                        if (date_create_from_format($date_format, $date) !== false) {
                            // 必须在下一次解析之前读取；有警告表示数值越界并已进位，如把 28/10/2033 当作 m/d/Y
                            $errors = DateTime::getLastErrors();
                            $datetime_format = ($time_format_str) ? "$date_format $time_format_str" : $date_format;
                            //获取日期时间对象；末尾的 | 让格式中没有的字段(如 Y年m月 的日)取 1 或 0，而不是当前时间
                            $datetime_obj = date_create_from_format($datetime_format . '|', $datetime);
                            if ($datetime_obj !== false) {
                                $timestamp = strtotime($datetime_obj->format('Y-m-d' . ($time_format_str ? ' H:i:s' : '')));
                                if ($errors === false || $errors['warning_count'] === 0) {
                                    return $timestamp;
                                }
                                $overflowed = $overflowed ?? $timestamp;
                            }
                        }
                    }
                    // 没有任何格式能准确匹配时，保留原来的进位结果
                    if ($overflowed !== null) {
                        return $overflowed;
                    }
                }

                throw new InvalidArgumentException('Param datetime must be a timestamp or a string time');
            }
        }
    }

    /**
     * 按指定输出格式严格解析；未指定的字段从 1970-01-01 00:00:00 开始。
     * 不接受自动进位、尾随字符或非规范补零；失败抛出 InvalidArgumentException。
     */
    public static function parseExact(string $datetime, string $format = 'Y-m-d H:i:s', ?string $timezone = null): int
    {
        if ($format === '' || strpos($datetime, "\0") !== false || strpos($format, "\0") !== false) {
            throw new InvalidArgumentException('Invalid date or format');
        }
        try {
            $zone = new DateTimeZone($timezone === null ? date_default_timezone_get() : $timezone);
        } catch (Exception $e) {
            throw new InvalidArgumentException('Invalid timezone', 0, $e);
        }
        $date = DateTime::createFromFormat('!' . $format, $datetime, $zone);
        $errors = DateTime::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format($format) !== $datetime) {
            throw new InvalidArgumentException('Date does not match format');
        }
        return $date->getTimestamp();
    }

    /** 判断日期是否严格匹配指定格式，不改变现有宽松解析行为。 */
    public static function isValidDate(string $datetime, string $format = 'Y-m-d', ?string $timezone = null): bool
    {
        try {
            self::parseExact($datetime, $format, $timezone);
            return true;
        } catch (InvalidArgumentException $e) {
            return false;
        }
    }

    /**
     * 将任意格式的时间转换为指定格式
     * @param string     $format   格式化字符串(默认为:Y-m-d H:i:s)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return false|string 格式化后的时间字符串
     */
    public static function format(string $format = 'Y-m-d H:i:s', $datetime = null)
    {
        return date($format, self::toTimestamp($datetime));
    }

    /**
     * 根据日期字符串, 修改指定时间, 并返回修改后的时间戳
     * @param string     $modifier 日期修改字符串
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 时间戳
     */
    public static function modifyTimestamp(string $modifier, $datetime = null): int
    {
        $date = new DateTime();
        $date->setTimestamp(self::toTimestamp($datetime));
        return $date->modify($modifier)->getTimestamp();
    }

    /**
     * 返回从当前时刻到当前自然日结束（次日 0:00，不含该时刻）的秒数，与 TimeRange::day() 的 end 一致；夏令时切换日按日历日计算。
     * @return int 秒数
     */
    public static function secondUntilMidnight(): int
    {
        $now = time();
        return TimeRange::day($now)['end'] - $now;
    }

    /**
     * @deprecated since 2.0, use secondUntilMidnight() instead
     */
    public static function secondEndToday(): int
    {
        return self::secondUntilMidnight();
    }

    /**
     * 返回一分钟的秒数,传入参数可以返回数分钟的秒数
     * @param int $minutes 分钟数,默认为1分钟
     * @return int 秒数
     */
    public static function secondMinute(int $minutes = 1): int
    {
        return 60 * $minutes;
    }

    /**
     * 返回一小时的秒数,传入参数可以返回数小时的秒数
     * @param int $hours 小时数,默认为1小时
     * @return int 秒数
     */
    public static function secondHour(int $hours = 1): int
    {
        return 3600 * $hours;
    }

    /**
     * 返回一天的秒数,传入参数可以返回数天的秒数
     * @param int $days 天数,默认为1天
     * @return int 秒数
     */
    public static function secondDay(int $days = 1): int
    {
        return 86400 * $days;
    }

    /**
     * 返回一周的秒数,传入参数可以返回数周的秒数
     * @param int $weeks 周数,默认为1周
     * @return int 秒数
     */
    public static function secondWeek(int $weeks = 1): int
    {
        return 604800 * $weeks;
    }

    /**
     * 讲时间转换为友好显示格式
     * @param int|string $datetime 时间日期的字符串或数字
     * @param string     $lang     语言,默认为中文,如果要显示英文传入en即可
     * @return string 转换后的友好时间格式
     */
    public static function toFriendly($datetime, string $lang = 'zh'): string
    {
        $interval = self::getDateDiff($datetime);

        $count = 0;
        $type = '';

        if ($interval->y) {
            $count = $interval->y;
            $type = $lang == 'zh' ? '年' : ' year';
        } elseif ($interval->m) {
            $count = $interval->m;
            $type = $lang == 'zh' ? '月' : ' month';
        } elseif ($interval->d) {
            $count = $interval->d;
            $type = $lang == 'zh' ? '天' : ' day';
        } elseif ($interval->h) {
            $count = $interval->h;
            $type = $lang == 'zh' ? '小时' : ' hour';
        } elseif ($interval->i) {
            $count = $interval->i;
            $type = $lang == 'zh' ? '分钟' : ' minute';
        } elseif ($interval->s) {
            $count = $interval->s;
            $type = $lang == 'zh' ? '秒' : ' second';
        }

        if (empty($type)) {
            return $lang == 'zh' ? '刚刚' : 'just now';
        } else {
            $future = $interval->invert === 1;
            if ($lang == 'zh') {
                return $count . $type . ($future ? '后' : '前');
            }
            $text = $count . $type . ($count > 1 ? 's' : '');
            return $future ? 'in ' . $text : $text . ' ago';
        }
    }

    /**
     * 判断日期是否为今天
     * @param string|int $datetime 时间日期
     * @return bool 如果是今天则返回True,否则返回False
     */
    public static function isToday($datetime): bool
    {
        return self::format('Y-m-d', $datetime) == self::format('Y-m-d');
    }

    /**
     * 判断日期是否为昨天
     * @param string|int $datetime 时间日期
     * @return bool 如果是昨天则返回True,否则返回False
     */
    public static function isYesterday($datetime): bool
    {
        return self::format('Y-m-d', $datetime) == self::format('Y-m-d', strtotime('-1 day'));
    }

    /**
     * 判断日期是否为明天
     * @param string|int $datetime 时间日期
     * @return bool 如果是明天则返回True,否则返回False
     */
    public static function isTomorrow($datetime): bool
    {
        return self::format('Y-m-d', $datetime) == self::format('Y-m-d', strtotime('+1 day'));
    }

    /**
     * 判断日期是否为本周
     * @param string|int $datetime 时间日期
     * @return bool 如果是本周则返回True,否则返回False
     */
    public static function isThisWeek($datetime): bool
    {
        $range = TimeRange::week();
        return TimeRange::contains($datetime, $range['start'], $range['end']);
    }

    /**
     * 判断日期是否为本月
     * @param string|int $datetime 时间日期
     * @return bool 如果是本月则返回True,否则返回False
     */
    public static function isThisMonth($datetime): bool
    {
        return self::format('Y-m', $datetime) == self::format('Y-m');
    }

    /**
     * 判断日期是否为今年
     * @param string|int $datetime 时间日期
     * @return bool 如果是今年则返回True,否则返回False
     */
    public static function isThisYear($datetime): bool
    {
        return self::format('Y', $datetime) == self::format('Y');
    }

    /**
     * 获得指定日期是星期几(默认为当前时间)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 星期几(1-7)
     */
    public static function getWeekDay($datetime = null): int
    {
        return intval(self::format('N', $datetime));
    }

    /**
     * 判断指定日期是否为平常日(周一到周五)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return bool 是平常日返回true,否则返回false
     */
    public static function isWeekday($datetime = null): bool
    {
        return in_array(self::getWeekDay($datetime), [1, 2, 3, 4, 5]);
    }

    /**
     * 判断指定日期是否为周末(周六和周日)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return bool 是周末返回true,否则返回false
     */
    public static function isWeekend($datetime = null): bool
    {
        return in_array(self::getWeekDay($datetime), [6, 7]);
    }

    //获得两个日期的差量对象,固定从较早时间向后计算,结果与参数顺序无关
    private static function getDateDiff($datetime, $new_datetime = null): \DateInterval
    {
        $timestamp = self::toTimestamp($datetime);
        $new_timestamp = self::toTimestamp($new_datetime);
        // 直接用时间戳构造,避免经本地时间字符串中转时丢失夏令时回拨的时刻。
        // 不足 23 小时必然不满一个日历日,按 UTC 计算;PHP 8.1 以下在本地时区计算时仍会受回拨影响。
        $zone = new DateTimeZone(abs($new_timestamp - $timestamp) < 82800 ? 'UTC' : date_default_timezone_get());
        $from = date_create('@' . min($timestamp, $new_timestamp))->setTimezone($zone);
        $to = date_create('@' . max($timestamp, $new_timestamp))->setTimezone($zone);
        $diff = date_diff($from, $to);
        $diff->invert = (int) ($timestamp > $new_timestamp);
        return $diff;
    }

    /**
     * 返回两个日期相差的秒数(如果之传入一个日期,则与当前时间比较)
     * @param $datetime
     * @param $new_datetime
     * @return int
     */
    public static function diffSeconds($datetime, $new_datetime = null): int
    {
        $timestamp = self::toTimestamp($datetime);
        $new_timestamp = self::toTimestamp($new_datetime);
        return abs($new_timestamp - $timestamp);
    }

    /**
     * 返回两个日期相差分钟数(如果之传入一个日期,则与当前时间比较)
     * @param $datetime
     * @param $new_datetime
     * @return int
     */
    public static function diffMinutes($datetime, $new_datetime = null): int
    {
        return intval(self::diffSeconds($datetime, $new_datetime) / 60);
    }

    /**
     * 返回两个日期相差小时数(如果之传入一个日期,则与当前时间比较)
     * @param $datetime
     * @param $new_datetime
     * @return int
     */
    public static function diffHours($datetime, $new_datetime = null): int
    {
        return intval(self::diffSeconds($datetime, $new_datetime) / 3600);
    }

    /**
     * 返回两个日期相差天数(如果只传入一个日期,则与当天时间比较)
     * @param int|string $datetime     要计算的时间
     * @param int|string $new_datetime 要比较的时间(默认为当前时间)
     * @return int 相差天数
     */
    public static function diffDays($datetime, $new_datetime = null): int
    {
        return self::getDateDiff($datetime, $new_datetime)->days;
    }

    /**
     * 返回两个日期相差星期数(如果只传入一个日期,则与当天时间比较)
     * @param int|string $datetime     要计算的时间
     * @param int|string $new_datetime 要比较的时间(默认为当前时间)
     * @return int 相差星期数
     */
    public static function diffWeeks($datetime, $new_datetime = null): int
    {
        return intval(self::diffDays($datetime, $new_datetime) / 7);
    }

    /**
     * 返回两个日期相差月数(如果只传入一个日期,则与当天时间比较)
     * @param int|string $datetime     要计算的时间
     * @param int|string $new_datetime 要比较的时间(默认为当前时间)
     * @return int 相差月数
     */
    public static function diffMonths($datetime, $new_datetime = null): int
    {
        $diff = self::getDateDiff($datetime, $new_datetime);
        return $diff->y * 12 + $diff->m;
    }

    /**
     * 返回两个日期相差年数(如果只传入一个日期,则与当前时间比较)
     * @param int|string $datetime     要计算的时间
     * @param int|string $new_datetime 要比较的时间(默认为当前时间)
     * @return int 相差年数
     */
    public static function diffYears($datetime, $new_datetime = null): int
    {
        return self::getDateDiff($datetime, $new_datetime)->y;
    }

    /**
     * 返回N分钟前的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $minute   分钟数(默认为1分钟)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前分钟0秒的时间戳
     * @return int 时间戳
     */
    public static function beforeMinute(int $minute = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::toTimestamp($datetime) - $minute * 60;
        return $round ? $timestamp - (int)date('s', $timestamp) : $timestamp;
    }

    /**
     * 返回N分钟后的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $minute   分钟数(默认为1分钟)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前分钟0秒的时间戳
     * @return int 时间戳
     */
    public static function afterMinute(int $minute = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::toTimestamp($datetime) + $minute * 60;
        return $round ? $timestamp - (int)date('s', $timestamp) : $timestamp;
    }

    /**
     * 返回N小时前的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $hour     小时数(默认为1小时)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前小时0分钟的时间戳
     * @return int 时间戳
     */
    public static function beforeHour(int $hour = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::toTimestamp($datetime) - $hour * 3600;
        return $round ? $timestamp - (int)date('i', $timestamp) * 60 - (int)date('s', $timestamp) : $timestamp;
    }

    /**
     * 返回N小时后的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $hour     小时数(默认为1小时)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前小时0分钟的时间戳
     * @return int 时间戳
     */
    public static function afterHour(int $hour = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::toTimestamp($datetime) + $hour * 3600;
        return $round ? $timestamp - (int)date('i', $timestamp) * 60 - (int)date('s', $timestamp) : $timestamp;
    }

    /**
     * 返回N天前的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $day      天数(默认为1天)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期0点的时间戳
     * @return int 时间戳
     */
    public static function beforeDay(int $day = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::modifyTimestamp(sprintf('-%d day', $day), $datetime);
        return $round ? strtotime(date('Y-m-d 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N天后的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $day      天数(默认为1天)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期0点的时间戳
     * @return int 时间戳
     */
    public static function afterDay(int $day = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::modifyTimestamp(sprintf('+%d day', $day), $datetime);
        return $round ? strtotime(date('Y-m-d 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N星期前的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $week     星期数(默认为1星期)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期0点的时间戳
     * @return int 时间戳
     */
    public static function beforeWeek(int $week = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::modifyTimestamp(sprintf('-%d week', $week), $datetime);
        return $round ? strtotime(date('Y-m-d 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N星期后的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $week     星期数(默认为1星期)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期0点的时间戳
     * @return int 时间戳
     */
    public static function afterWeek(int $week = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::modifyTimestamp(sprintf('+%d week', $week), $datetime);
        return $round ? strtotime(date('Y-m-d 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N月前的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $month    月数(默认为1个月)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期1号0点的时间戳
     * @return int 时间戳
     */
    public static function beforeMonth(int $month = 1, $datetime = null, bool $round = false): int
    {
        // 取整时从当月 1 号开始计算，避免 3 月 31 日减 1 个月进位回 3 月。
        $modifier = $round ? 'first day of -%d month' : '-%d month';
        $timestamp = self::modifyTimestamp(sprintf($modifier, $month), $datetime);
        return $round ? strtotime(date('Y-m-1 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N月后的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $month    月数(默认为1个月)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期1号0点的时间戳
     * @return int 时间戳
     */
    public static function afterMonth(int $month = 1, $datetime = null, bool $round = false): int
    {
        // 取整时从当月 1 号开始计算，避免 1 月 31 日加 1 个月进位到 3 月。
        $modifier = $round ? 'first day of +%d month' : '+%d month';
        $timestamp = self::modifyTimestamp(sprintf($modifier, $month), $datetime);
        return $round ? strtotime(date('Y-m-1 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N年前的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $year     年数(默认为1年)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期1月1号0点的时间戳
     * @return int 时间戳
     */
    public static function beforeYear(int $year = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::modifyTimestamp(sprintf('-%d year', $year), $datetime);
        return $round ? strtotime(date('Y-1-1 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 返回N年后的时间戳,传入第二个参数,则从该时间开始计算
     * @param int        $year     年数(默认为1年)
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @param bool       $round    是否取整(默认false),如果传入true,则返回当前日期1月1号0点的时间戳
     * @return int 时间戳
     */
    public static function afterYear(int $year = 1, $datetime = null, bool $round = false): int
    {
        $timestamp = self::modifyTimestamp(sprintf('+%d year', $year), $datetime);
        return $round ? strtotime(date('Y-1-1 00:00:00', $timestamp)) : $timestamp;
    }

    /**
     * 获得秒级/毫秒级/微秒级/纳秒级时间戳
     * @param int $level 默认0,获得秒级时间戳. 1.毫秒级时间戳; 2.微秒级时间戳; 3.纳米级时间戳
     * @return int 时间戳
     */
    public static function getTimestamp(int $level = 0): int
    {
        if ($level === 0) {
            return time();
        }
        if ($level < 1 || $level > 3) {
            throw new InvalidArgumentException('Unsupported timestamp level');
        }
        list($msc, $sec) = explode(' ', microtime());
        $digits = $level === 1 ? 3 : ($level === 2 ? 6 : 9);
        // microtime 只提供微秒精度；纳秒单位末三位为 0，避免浮点数损失。
        $value = $sec . substr(substr($msc, 2, 6) . '000', 0, $digits);
        if (strlen($value) > strlen((string) PHP_INT_MAX)
            || (strlen($value) === strlen((string) PHP_INT_MAX) && strcmp($value, (string) PHP_INT_MAX) > 0)) {
            throw new \OverflowException('Timestamp exceeds PHP_INT_MAX');
        }
        return (int) $value;
    }

    /**
     * 获得毫秒级的时间戳
     * @return int 毫秒级时间戳
     */
    public static function getMilliTimestamp(): int
    {
        return self::getTimestamp(1);
    }

    /**
     * 获得微秒级的时间戳
     * @return int 微秒级时间戳
     */
    public static function getMicroTimestamp(): int
    {
        return self::getTimestamp(2);
    }

    /**
     * 获得纳秒级的时间戳
     * @return int 纳秒级时间戳
     */
    public static function getNanoTimestamp(): int
    {
        return self::getTimestamp(3);
    }

    /**
     * 判断该日期是否为闰年
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return bool 闰年返回true,否则返回false
     */
    public static function isLeapYear($datetime = null): bool
    {
        return self::format('L', $datetime) == 1;
    }

    /**
     * 判断该日期的当年有多少天
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 该年的天数
     */
    public static function daysInYear($datetime = null): int
    {
        return self::isLeapYear($datetime) ? 366 : 365;
    }

    /**
     * 判断该日期的当月有多少天
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 该月的天数
     */
    public static function daysInMonth($datetime = null): int
    {
        return intval(self::format('t', $datetime));
    }

    /**
     * 不同时区的时间转换
     * @param string      $toTimezone   目标时区
     * @param string|null $fromTimezone 原时区(默认为当前PHP运行环境所设置的时区)
     * @param int|string|null $datetime 任意格式的时间字符串或时间戳(默认或传 null 为当前时间)
     * @param string      $format       格式化字符串
     * @return string
     * @throws Exception
     */
    public static function timezoneFormat(string $toTimezone, ?string $fromTimezone = null, $datetime = 'now', string $format = 'Y-m-d H:i:s'): string
    {
        // 与其他方法一致,null 表示当前时间
        $datetime = $datetime ?? 'now';
        if (is_int($datetime) || self::isTimestamp($datetime)) {
            $date = new DateTime();
            $date->setTimestamp((int) $datetime);
            $date->setTimezone(new DateTimeZone('UTC'));
        } else {
            if ($fromTimezone === null) {
                $fromTimezone = date_default_timezone_get();
            }
            $date = new DateTime($datetime, new DateTimeZone($fromTimezone));
        }
        $date->setTimezone(new DateTimeZone($toTimezone));
        return $date->format($format);
    }

    /**
     * 比较两个时间的大小,如果第二个参数为空,则与当前时间比较
     * @param $datetime1
     * @param $datetime2
     * @return int 第一个时间大于第二个时间则返回1,小于则返回-1,相等时则返回0
     */
    public static function compare($datetime1, $datetime2 = null): int
    {
        $timestamp1 = self::toTimestamp($datetime1);
        $timestamp2 = self::toTimestamp($datetime2);
        if ($timestamp1 > $timestamp2) {
            return 1;
        } elseif ($timestamp1 < $timestamp2) {
            return -1;
        } else {
            return 0;
        }
    }

    /**
     * 获取当前时间
     * @param string $format 格式化字符串(默认为:Y-m-d H:i:s)
     * @return string
     */
    public static function now(string $format = 'Y-m-d H:i:s'): string
    {
        return date($format);
    }

    /**
     * 返回当前的年份,如2025
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前年份
     */
    public static function getYear($datetime = null): int
    {
        return intval(date('Y', self::toTimestamp($datetime)));
    }

    /**
     * 返回当前的季度,如1,2,3,4
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前季度
     */
    public static function getQuarter($datetime = null): int
    {
        return intval(ceil(date('n', self::toTimestamp($datetime)) / 3));
    }

    /**
     * 返回当前的月份,如1,2,3,4,5,6,7,8,9,10,11,12
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前月份
     */
    public static function getMonth($datetime = null): int
    {
        return intval(date('m', self::toTimestamp($datetime)));
    }

    /**
     * 返回当前是该年的第几周
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前周数
     */
    public static function getWeek($datetime = null): int
    {
        return intval(date('W', self::toTimestamp($datetime)));
    }

    /**
     * 返回当前是该月的第几天
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前天数
     */
    public static function getDay($datetime = null): int
    {
        return intval(date('d', self::toTimestamp($datetime)));
    }

    /**
     * 返回当前是该天的第几小时
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前小时数
     */
    public static function getHour($datetime = null): int
    {
        return intval(date('H', self::toTimestamp($datetime)));
    }

    /**
     * 返回当前是该小时的第几分钟
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前分钟数
     */
    public static function getMinute($datetime = null): int
    {
        return intval(date('i', self::toTimestamp($datetime)));
    }

    /**
     * 返回当前是该分钟的第几秒
     * @param int|string $datetime 任意格式时间字符串或时间戳(默认为当前时间)
     * @return int 当前秒数
     */
    public static function getSecond($datetime = null): int
    {
        return intval(date('s', self::toTimestamp($datetime)));
    }

    /**
     * 后续开发计划:
     * TODO: 修改before和after相关方法,使取整不仅可以向前,还可以向后,如afterMonth可以返回该月最后一天的23点59分59秒的时间戳
     */
}
