<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Helper untuk perhitungan uang menggunakan bcmath.
 * Semua operasi menggunakan skala 2 (dua desimal).
 */
final class Money
{
    private const SCALE = 2;

    /**
     * Tambah dua nilai uang.
     */
    public static function add(string $a, string $b): string
    {
        return bcadd($a, $b, self::SCALE);
    }

    /**
     * Kurang nilai uang.
     */
    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::SCALE);
    }

    /**
     * Kali nilai uang dengan pengali.
     */
    public static function mul(string $value, string $multiplier): string
    {
        return bcmul($value, $multiplier, self::SCALE);
    }

    /**
     * Bagi nilai uang dengan pembagi.
     */
    public static function div(string $value, string $divisor): string
    {
        if (bccomp($divisor, '0', self::SCALE) === 0) {
            throw new InvalidArgumentException('Division by zero.');
        }

        return bcdiv($value, $divisor, self::SCALE);
    }

    /**
     * Bandingkan dua nilai uang.
     * Return: -1 jika a < b, 0 jika sama, 1 jika a > b.
     */
    public static function compare(string $a, string $b): int
    {
        return bccomp($a, $b, self::SCALE);
    }

    /**
     * Cek apakah a sama dengan b.
     */
    public static function equals(string $a, string $b): bool
    {
        return bccomp($a, $b, self::SCALE) === 0;
    }

    /**
     * Cek apakah a lebih besar dari b.
     */
    public static function greaterThan(string $a, string $b): bool
    {
        return bccomp($a, $b, self::SCALE) === 1;
    }

    /**
     * Cek apakah a lebih kecil dari b.
     */
    public static function lessThan(string $a, string $b): bool
    {
        return bccomp($a, $b, self::SCALE) === -1;
    }

    /**
     * Cek apakah a lebih besar atau sama dengan b.
     */
    public static function greaterThanOrEqual(string $a, string $b): bool
    {
        return bccomp($a, $b, self::SCALE) >= 0;
    }

    /**
     * Cek apakah a lebih kecil atau sama dengan b.
     */
    public static function lessThanOrEqual(string $a, string $b): bool
    {
        return bccomp($a, $b, self::SCALE) <= 0;
    }

    /**
     * Format nilai uang ke string dengan 2 desimal.
     */
    public static function format(string $value): string
    {
        return number_format((float) $value, self::SCALE, '.', '');
    }

    /**
     * Hitung total dari array nilai.
     */
    public static function sum(array $values): string
    {
        $total = '0.00';

        foreach ($values as $value) {
            $total = bcadd($total, (string) $value, self::SCALE);
        }

        return $total;
    }

    /**
     * Validasi format desimal (skala maksimal 2).
     */
    public static function isValid(string $value): bool
    {
        return preg_match('/^-?\d+(\.\d{1,2})?$/', $value) === 1;
    }

    /**
     * Normalisasi ke format 2 desimal.
     */
    public static function normalize(string $value): string
    {
        return bcadd($value, '0', self::SCALE);
    }

    /**
     * Ambil nilai absolut.
     */
    public static function abs(string $value): string
    {
        return self::lessThan($value, '0') ? self::mul($value, '-1') : $value;
    }

    /**
     * Pembulatan ke bawah.
     */
    public static function floor(string $value): string
    {
        $floored = bcadd($value, '0', 0);

        return self::lessThan($value, '0') && self::lessThan($value, $floored)
            ? bcsub($floored, '1', self::SCALE)
            : $floored.'.00';
    }

    /**
     * Pembulatan ke atas.
     */
    public static function ceil(string $value): string
    {
        $floored = bcadd($value, '0', 0);

        return self::greaterThan($value, '0') && self::greaterThan($value, $floored)
            ? bcadd($floored, '1', self::SCALE)
            : $floored.'.00';
    }
}
