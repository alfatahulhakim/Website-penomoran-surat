<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    public const CREATED_AT = 'waktu';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'aksi', 'surat_id', 'detail', 'ip', 'user_agent', 'waktu'];

    protected function casts(): array
    {
        return ['detail' => 'array', 'waktu' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
