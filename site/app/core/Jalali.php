<?php
declare(strict_types=1);

/** Jalali (Solar Hijri) calendar conversion and formatting. */
final class Jalali
{
    public const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    public const WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];

    public static function fromGregorian(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }

    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + (intdiv($jy, 33) * 8) + intdiv(($jy % 33) + 3, 4) + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) $days++;
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $leap = (($gy % 4 === 0) && ($gy % 100 !== 0)) || ($gy % 400 === 0);
        $sal_a = [0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        for ($gm = 0; $gm < 13 && $gd > $sal_a[$gm]; $gm++) $gd -= $sal_a[$gm];
        return [$gy, $gm, $gd];
    }

    public static function monthLength(int $jy, int $jm): int
    {
        if ($jm <= 6) return 31;
        if ($jm <= 11) return 30;
        // Esfand: 30 days in leap years.
        [$gy, $gm, $gd] = self::toGregorian($jy + 1, 1, 1);
        $nextNowruz = mktime(0, 0, 0, $gm, $gd, $gy);
        [$gy, $gm, $gd] = self::toGregorian($jy, 12, 1);
        $esfand1 = mktime(0, 0, 0, $gm, $gd, $gy);
        return (int)round(($nextNowruz - $esfand1) / 86400);
    }

    /** Format a Y-m-d[ H:i:s] string. Tokens: Y y m n d j F l H i  (digits are Persian). */
    public static function format(string $datetime, string $format = 'Y/m/d'): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) return '';
        [$jy, $jm, $jd] = self::fromGregorian((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
        $w = ((int)date('w', $ts) + 1) % 7;
        $out = '';
        $len = strlen($format);
        for ($i = 0; $i < $len; $i++) {
            $c = $format[$i];
            if ($c === '\\' && $i + 1 < $len) { $out .= $format[++$i]; continue; }
            $out .= match ($c) {
                'Y' => (string)$jy,
                'y' => substr((string)$jy, -2),
                'm' => str_pad((string)$jm, 2, '0', STR_PAD_LEFT),
                'n' => (string)$jm,
                'd' => str_pad((string)$jd, 2, '0', STR_PAD_LEFT),
                'j' => (string)$jd,
                'F' => self::MONTHS[$jm - 1],
                'l' => self::WEEKDAYS[$w],
                'H' => date('H', $ts),
                'i' => date('i', $ts),
                default => $c,
            };
        }
        return fa_digits($out);
    }

    /** "1403/9/14" (any digits) -> "2024-12-04", or null. */
    public static function parse(string $s): ?string
    {
        $s = en_digits(trim($s));
        if (!preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})$#', $s, $m)) return null;
        [$jy, $jm, $jd] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        if ($jy < 1300 || $jy > 1500 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > self::monthLength($jy, $jm)) return null;
        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, $jd);
        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    /** Gregorian Y-m-d -> "1403/09/14" with Latin digits (for inputs). */
    public static function toInput(?string $date): string
    {
        if (!$date) return '';
        $ts = strtotime($date);
        [$jy, $jm, $jd] = self::fromGregorian((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    /** Friendly relative day: امروز / فردا / پنجشنبه ۱۵ آذر */
    public static function dayLabel(string $date): string
    {
        $d = date('Y-m-d', strtotime($date));
        if ($d === date('Y-m-d')) return 'امروز';
        if ($d === date('Y-m-d', strtotime('+1 day'))) return 'فردا';
        return self::format($d, 'l j F');
    }
}
