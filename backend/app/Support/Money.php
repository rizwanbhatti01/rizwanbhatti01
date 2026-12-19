<?php

namespace App\Support;

/** Decimal-safe money arithmetic on string amounts (bcmath, scale 2). Never uses floats. */
final class Money
{
    public const SCALE = 2;

    public static function norm(string|int|float|null $v): string
    {
        $v = trim((string) ($v ?? '0'));
        if ($v === '') {
            $v = '0';
        }
        if (!preg_match('/^-?\d+(\.\d+)?$/', $v)) {
            throw new \InvalidArgumentException("Invalid decimal amount: {$v}");
        }
        return bcadd($v, '0', self::SCALE);
    }

    public static function add(string $a, string $b): string { return bcadd(self::norm($a), self::norm($b), self::SCALE); }
    public static function sub(string $a, string $b): string { return bcsub(self::norm($a), self::norm($b), self::SCALE); }
    public static function cmp(string $a, string $b): int { return bccomp(self::norm($a), self::norm($b), self::SCALE); }
    public static function format(string $v): string
    {
        $v = self::norm($v);
        $neg = str_starts_with($v, '-');
        [$i, $d] = explode('.', ltrim($v, '-'));
        return ($neg ? '-' : '') . preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $i) . '.' . $d;
    }
}
