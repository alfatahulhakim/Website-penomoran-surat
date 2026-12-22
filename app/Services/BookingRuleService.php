<?php

namespace App\Services;

use App\Models\HariLibur;
use App\Models\PaketBooking;
use App\Models\Penandatangan;
use App\Models\TugasKadis;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BookingRuleService
{
    /**
     * Validasi apakah tanggal merupakan hari kerja (bukan Sabtu/Minggu & bukan tanggal merah).
     */
    public function pastikanHariKerja(string $tanggal): void
    {
        $date = Carbon::parse($tanggal);

        if ($date->isWeekend()) {
            throw ValidationException::withMessages([
                'tgl_surat' => "Tanggal {$date->format('d/m/Y')} adalah akhir pekan ({$date->translatedFormat('l')}) dan tidak dapat dipilih untuk penomoran surat.",
            ]);
        }

        $libur = HariLibur::whereDate('tanggal', $date->toDateString())->first();
        if ($libur) {
            throw ValidationException::withMessages([
                'tgl_surat' => "Tanggal {$date->format('d/m/Y')} adalah hari libur ({$libur->keterangan}) dan tidak dapat dipilih.",
            ]);
        }
    }

    /**
     * Cek apakah penandatangan yang dipilih adalah Kadis dan sedang ada ST / Dinas Luar pada tanggal tersebut.
     */
    public function cekStatusKadis(int $penandatanganId, string $tanggal): ?TugasKadis
    {
        $penandatangan = Penandatangan::find($penandatanganId);
        if (! $penandatangan) {
            return null;
        }

        $jabatan = strtolower($penandatangan->jabatan);
        $isKadis = str_contains($jabatan, 'kepala dinas') || str_contains($jabatan, 'kadis');

        if (! $isKadis) {
            return null;
        }

        $date = Carbon::parse($tanggal)->toDateString();

        return TugasKadis::whereDate('tanggal_mulai', '<=', $date)
            ->whereDate('tanggal_selesai', '>=', $date)
            ->first();
    }

    /**
     * Generate kode paket unik: PKT-YYYYMM-001
     */
    public function generateKodePaket(): string
    {
        $prefix = 'PKT-' . now()->format('Ym') . '-';
        $last = PaketBooking::where('kode_paket', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($last) {
            $lastSeq = (int) substr($last->kode_paket, -3);
            $nextNumber = $lastSeq + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}