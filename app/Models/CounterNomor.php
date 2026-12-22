<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CounterNomor extends Model
{
    protected $table = 'counter_nomor';

    protected $fillable = ['jenis_id', 'tahun', 'nomor_terakhir'];
}
