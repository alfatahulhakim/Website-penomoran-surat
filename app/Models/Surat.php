<?php

namespace App\Models;

use App\Enums\SuratStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Surat extends Model
{
    use SoftDeletes;

    protected $table = 'surat';
    public function paketBooking(): BelongsTo
{
    return $this->belongsTo(PaketBooking::class, 'paket_booking_id');
}

public function tugasKadis(): BelongsTo
{
    return $this->belongsTo(TugasKadis::class, 'tugas_kadis_id');
}

    protected $fillable = [
        'jenis_id', 'klasifikasi_id', 'bidang_id', 'penandatangan_id', 'no_urut',
        'tahun', 'nomor_lengkap', 'status', 'nama_pemohon', 'perihal', 'tujuan',
        'tgl_booking', 'batas_booking', 'tgl_surat', 'alasan_backdate',
        'alasan_batal', 'alasan_lepas', 'file_path', 'keterangan',
        'batch_booking', 'created_by', 'updated_by', 'paket_booking_id', 'tugas_kadis_id',
        'penandatangan_pengganti_nama', 'penandatangan_pengganti_jabatan',
    ];

    protected function casts(): array
    {
        return [
            'status' => SuratStatus::class,
            'tgl_booking' => 'datetime',
            'batas_booking' => 'datetime',
            'tgl_surat' => 'date',
        ];
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class, 'jenis_id');
    }

    public function klasifikasi(): BelongsTo
    {
        return $this->belongsTo(Klasifikasi::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Penandatangan::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'surat_id')->latest();
    }
}
