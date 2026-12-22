<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class HariLibur extends Model
{
    protected $table = 'hari_libur';

    protected $fillable = [
        'tanggal',
        'keterangan',
        'jenis',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    /**
     * Cek apakah suatu tanggal adalah akhir pekan (Sabtu/Minggu) atau tercatat di tabel hari_libur.
     */
    public static function isLibur(Carbon|string $tanggal): bool
    {
        $date = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        if ($date->isWeekend()) {
            return true;
        }

        return self::query()->whereDate('tanggal', $date->toDateString())->exists();
    }

    /**
     * Tambahkan N hari kerja (otomatis melewati Sabtu, Minggu, dan tabel hari_libur).
     */
    public static function tambahHariKerja(Carbon|string $tanggalMulai, int $jumlahHariKerja): Carbon
    {
        $date = ($tanggalMulai instanceof Carbon ? $tanggalMulai : Carbon::parse($tanggalMulai))->copy();
        $ditambahkan = 0;

        while ($ditambahkan < $jumlahHariKerja) {
            $date->addDay();
            if (! self::isLibur($date)) {
                $ditambahkan++;
            }
        }

        return $date;
    }
}