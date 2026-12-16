<?php

namespace App\Services\Pharmacy;

/**
 * Decimal helper berbasis bcmath untuk kuantitas farmasi (3 desimal)
 * dan uang (2 desimal). Tidak memakai float untuk perhitungan stok/HPP.
 */
class Decimal
{
    public const QTY_SCALE = 3;

    public const MONEY_SCALE = 2;

    public const INTERNAL_SCALE = 6;

    public static function norm(mixed $value, int $scale = self::INTERNAL_SCALE): string
    {
        if ($value === null || $value === '') {
            return '0';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            $value = number_format((float) $value, $scale, '.', '');
        }
        $value = trim((string) $value);
        if (! is_numeric($value)) {
            throw new \InvalidArgumentException('Nilai desimal tidak valid.');
        }
        if (str_contains(strtolower($value), 'e')) {
            $value = number_format((float) $value, $scale, '.', '');
        }

        return bcadd($value, '0', $scale);
    }

    public static function add(mixed $a, mixed $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcadd(self::norm($a, $scale + 2), self::norm($b, $scale + 2), $scale);
    }

    public static function sub(mixed $a, mixed $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcsub(self::norm($a, $scale + 2), self::norm($b, $scale + 2), $scale);
    }

    public static function mul(mixed $a, mixed $b, int $scale = self::INTERNAL_SCALE): string
    {
        return bcmul(self::norm($a, 8), self::norm($b, 8), $scale);
    }

    public static function div(mixed $a, mixed $b, int $scale = self::INTERNAL_SCALE): string
    {
        $den = self::norm($b, 8);
        if (bccomp($den, '0', 8) === 0) {
            throw new \InvalidArgumentException('Pembagian dengan nol.');
        }

        return bcdiv(self::norm($a, 8), $den, $scale);
    }

    public static function cmp(mixed $a, mixed $b, int $scale = self::INTERNAL_SCALE): int
    {
        return bccomp(self::norm($a, $scale), self::norm($b, $scale), $scale);
    }

    public static function round(mixed $value, int $scale = self::INTERNAL_SCALE): string
    {
        $v = self::norm($value, $scale + 4);
        $neg = str_starts_with($v, '-');
        $abs = $neg ? substr($v, 1) : $v;
        $half = '0.'.str_repeat('0', $scale).'5';
        $rounded = bcadd($abs, $half, $scale);

        return $neg && bccomp($rounded, '0', $scale) !== 0 ? '-'.$rounded : $rounded;
    }

    public static function qty(mixed $value): string
    {
        return self::round($value, self::QTY_SCALE);
    }

    public static function money(mixed $value): string
    {
        return self::round($value, self::MONEY_SCALE);
    }

    public static function float(mixed $value): float
    {
        return (float) self::norm($value);
    }

    public static function isPositive(mixed $value): bool
    {
        return self::cmp($value, 0) > 0;
    }

    public static function isWhole(mixed $value, int $scale = self::QTY_SCALE): bool
    {
        $v = self::round($value, $scale);
        $frac = str_contains($v, '.') ? rtrim(explode('.', $v, 2)[1], '0') : '';

        return $frac === '';
    }
}
