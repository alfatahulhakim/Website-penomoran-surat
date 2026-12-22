<?php

namespace App\Services;

use App\Enums\SuratStatus;
use App\Models\HariLibur;
use App\Models\CounterNomor;
use App\Models\JenisSurat;
use App\Models\LogAktivitas;
use App\Models\RiwayatStatus;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NomorSuratService
{
    /**
     * @param array<string, mixed> $data
     * @return list<Surat>
     */
    public function booking(array $data, User $user): array
    {
        return DB::transaction(function () use ($data, $user): array {
            $batch = (string) str()->uuid();
            $suratList = [];

            for ($i = 0; $i < (int) $data['jumlah']; $i++) {
                $suratList[] = $this->createNumber($data, $user, SuratStatus::Dibooking, $batch);
            }

            return $suratList;
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function terbitkan(array $data, User $user): Surat
    {
        return DB::transaction(fn (): Surat => $this->createNumber($data, $user, SuratStatus::Terbit));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function lengkapi(Surat $surat, array $data, User $user): Surat
    {
        return DB::transaction(function () use ($surat, $data, $user): Surat {
            $before = $surat->status->value;
            $surat->fill($data);
            $surat->status = SuratStatus::Terbit;
            $surat->updated_by = $user->id;
            $surat->save();
            $this->history($surat, $before, SuratStatus::Terbit, 'Data booking dilengkapi', $user);
            $this->audit($user, 'surat_dilengkapi', $surat, ['nomor' => $surat->nomor_lengkap]);

            return $surat;
        });
    }

    public function ubahStatus(Surat $surat, SuratStatus $status, string $catatan, User $user): Surat
    {
        return DB::transaction(function () use ($surat, $status, $catatan, $user): Surat {
            $before = $surat->status->value;
            $surat->status = $status;
            $surat->updated_by = $user->id;

            if ($status === SuratStatus::TidakTerpakai) {
                $surat->alasan_lepas = $catatan;
            } elseif ($status === SuratStatus::Dibatalkan) {
                $surat->alasan_batal = $catatan;
            }

            $surat->save();
            $this->history($surat, $before, $status, $catatan, $user);
            $action = $status === SuratStatus::Dibatalkan ? 'surat_dibatalkan' : 'booking_dilepas';
            $this->audit($user, $action, $surat, ['alasan' => $catatan]);

            return $surat;
        });
    }

    public function expireBookings(): int
    {
        return DB::transaction(function (): int {
            $expired = Surat::query()
                ->where('status', SuratStatus::Dibooking->value)
                ->where('batas_booking', '<', now())
                ->lockForUpdate()
                ->get();

            foreach ($expired as $surat) {
                $surat->status = SuratStatus::Kedaluwarsa;
                $surat->save();
                $this->history($surat, SuratStatus::Dibooking->value, SuratStatus::Kedaluwarsa, 'Melewati batas waktu booking', null);
                $this->audit(null, 'booking_kedaluwarsa', $surat, ['nomor' => $surat->nomor_lengkap]);
            }

            return $expired->count();
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    private function createNumber(array $data, User $user, SuratStatus $status, ?string $batch = null): Surat
    {
        $year = isset($data['tgl_surat']) ? Carbon::parse($data['tgl_surat'])->year : now()->year;
        $jenis = JenisSurat::query()
            ->where('aktif', true)
            ->findOrFail($data['jenis_id']);

        // Kunci baris counter di transaksi supaya nomor tidak terbit ganda.
        DB::table('counter_nomor')->insertOrIgnore([
            'jenis_id' => $jenis->id,
            'tahun' => $year,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $counter = CounterNomor::query()
            ->where('jenis_id', $jenis->id)
            ->where('tahun', $year)
            ->lockForUpdate()
            ->firstOrFail();
        $urut = (int) $counter->nomor_terakhir + 1;
        $counter->update(['nomor_terakhir' => $urut]);
        $nomor = str_replace(
            ['{klasifikasi}', '{urut}', '{jenis}', '{unit}', '{tahun}'],
            [
                (string) \App\Models\Klasifikasi::query()->findOrFail($data['klasifikasi_id'])->kode,
                (string) $urut,
                $jenis->kode,
                (string) setting('kode_unit', 'DISKOMINSA'),
                (string) $year,
            ],
            $jenis->format_nomor,
        );
        $now = now();
        $deadline = $status === SuratStatus::Dibooking
            ? HariLibur::tambahHariKerja($now, (int) setting('batas_booking_hari', 3))->endOfDay()
            : null;

        unset($data['jumlah']);
        $surat = Surat::query()->create([
            ...$data,
            'no_urut' => $urut,
            'tahun' => $year,
            'nomor_lengkap' => $nomor,
            'status' => $status,
            'tgl_booking' => $status === SuratStatus::Dibooking ? $now : null,
            'batas_booking' => $deadline,
            'batch_booking' => $batch,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
        $this->history($surat, null, $status, $status === SuratStatus::Dibooking ? 'Nomor dibooking' : 'Nomor langsung diterbitkan', $user);
        $this->audit($user, $status === SuratStatus::Dibooking ? 'booking_dibuat' : 'surat_diterbitkan', $surat, ['nomor' => $nomor]);

        return $surat;
    }

    private function history(Surat $surat, ?string $before, SuratStatus $after, ?string $note, ?User $user): void
    {
        RiwayatStatus::query()->create([
            'surat_id' => $surat->id,
            'status_sebelum' => $before,
            'status_sesudah' => $after->value,
            'catatan' => $note,
            'user_id' => $user?->id,
        ]);
    }

    /**
     * @param array<string, mixed> $detail
     */
    public function audit(?User $user, string $action, ?Surat $surat = null, array $detail = []): void
    {
        LogAktivitas::query()->create([
            'user_id' => $user?->id,
            'aksi' => $action,
            'surat_id' => $surat?->id,
            'detail' => $detail,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
