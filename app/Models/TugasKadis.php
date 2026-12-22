<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TugasKadis extends Model
{
    protected $table = 'tugas_kadis';

    protected $fillable = [
        'nomor_st',
        'tanggal_st',
        'tanggal_mulai',
        'tanggal_selesai',
        'keperluan_st',
        'nomor_nd',
        'tanggal_nd',
        'nd_mulai',
        'nd_selesai',
        'pejabat_pengganti_nama',
        'pejabat_pengganti_nip',
        'pejabat_pengganti_jabatan',
    ];

    protected $casts = [
        'tanggal_st' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'tanggal_nd' => 'date',
        'nd_mulai' => 'date',
        'nd_selesai' => 'date',
    ];
}