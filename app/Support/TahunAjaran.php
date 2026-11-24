<?php

namespace App\Support;

use Carbon\Carbon;
use InvalidArgumentException;

class TahunAjaran
{
    public static function getBulanAwal(): int
    {
        return (int) config('anak_asuh.bulan_awal_ta', 7);
    }

    public static function fromDate(Carbon|string $date): string
    {
        $d = is_string($date) ? Carbon::parse($date) : $date;
        $bulanAwal = self::getBulanAwal();

        $year = (int) $d->format('Y');
        $month = (int) $d->format('n');

        if ($month >= $bulanAwal) {
            return sprintf('%04d/%04d', $year, $year + 1);
        }

        return sprintf('%04d/%04d', $year - 1, $year);
    }

    public static function current(): string
    {
        return self::fromDate(Carbon::now());
    }

    public static function range(string $ta): array
    {
        if (! self::isValid($ta)) {
            throw new InvalidArgumentException("Format tahun ajaran tidak valid: {$ta}");
        }

        [$startYear, $endYear] = explode('/', $ta);
        $bulanAwal = self::getBulanAwal();

        $mulai = Carbon::create((int) $startYear, $bulanAwal, 1, 0, 0, 0);
        $selesai = (clone $mulai)->addYear()->subSecond();

        return [$mulai, $selesai];
    }

    public static function next(string $ta): string
    {
        if (! self::isValid($ta)) {
            throw new InvalidArgumentException("Format tahun ajaran tidak valid: {$ta}");
        }

        [$startYear, $endYear] = explode('/', $ta);

        return sprintf('%04d/%04d', (int) $startYear + 1, (int) $endYear + 1);
    }

    public static function previous(string $ta): string
    {
        if (! self::isValid($ta)) {
            throw new InvalidArgumentException("Format tahun ajaran tidak valid: {$ta}");
        }

        [$startYear, $endYear] = explode('/', $ta);

        return sprintf('%04d/%04d', (int) $startYear - 1, (int) $endYear - 1);
    }

    public static function isValid(string $ta): bool
    {
        if (! preg_match('/^(\d{4})\/(\d{4})$/', $ta, $matches)) {
            return false;
        }

        $y1 = (int) $matches[1];
        $y2 = (int) $matches[2];

        return $y2 === $y1 + 1;
    }
}
