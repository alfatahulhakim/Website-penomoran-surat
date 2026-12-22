<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketBooking extends Model
{
    protected $table = 'paket_booking';

    protected $fillable = [
        'kode_paket',
        'nama_paket',
        'bidang_id',
        'nama_pemohon',
        'user_id',
    ];

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'paket_booking_id');
    }
}