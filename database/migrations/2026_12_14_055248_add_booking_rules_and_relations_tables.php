<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Hari Libur Nasional & Cuti Bersama
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('keterangan');
            $table->enum('jenis', ['nasional', 'cuti_bersama'])->default('nasional');
            $table->timestamps();
        });

        // 2. Tabel Tugas Kadis (ST) & Nota Dinas Pelimpahan Wewenang
        Schema::create('tugas_kadis', function (Blueprint $table) {
            $table->id();
            // Kartu 1: Data Surat Tugas (ST) / Dinas Luar (DL) Kadis
            $table->string('nomor_st');
            $table->date('tanggal_st');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keperluan_st')->nullable();

            // Kartu 2: Data Nota Dinas (ND) Pelimpahan Penandatangan
            $table->string('nomor_nd')->nullable();
            $table->date('tanggal_nd')->nullable();
            $table->date('nd_mulai')->nullable();
            $table->date('nd_selesai')->nullable();
            $table->string('pejabat_pengganti_nama')->nullable();
            $table->string('pejabat_pengganti_nip')->nullable();
            $table->string('pejabat_pengganti_jabatan')->nullable();
            $table->timestamps();
        });

        // 3. Tabel Paket Booking (Untuk Booking Per Paket / Multi-Surat)
        Schema::create('paket_booking', function (Blueprint $table) {
            $table->id();
            $table->string('kode_paket')->unique(); // Contoh: PKT-202612-001
            $table->string('nama_paket'); // Contoh: Pengadaan Server Kominfo
            $table->foreignId('bidang_id')->constrained('bidang')->restrictOnDelete();
            $table->string('nama_pemohon');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 4. Relasi tambahan pada tabel surat yang sudah ada
        Schema::table('surat', function (Blueprint $table) {
            $table->foreignId('paket_booking_id')->nullable()->after('id')->constrained('paket_booking')->nullOnDelete();
            $table->foreignId('tugas_kadis_id')->nullable()->after('penandatangan_id')->constrained('tugas_kadis')->nullOnDelete();
            $table->string('penandatangan_pengganti_nama')->nullable()->after('tugas_kadis_id');
            $table->string('penandatangan_pengganti_jabatan')->nullable()->after('penandatangan_pengganti_nama');
        });
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropForeign(['paket_booking_id']);
            $table->dropForeign(['tugas_kadis_id']);
            $table->dropColumn([
                'paket_booking_id',
                'tugas_kadis_id',
                'penandatangan_pengganti_nama',
                'penandatangan_pengganti_jabatan',
            ]);
        });

        Schema::dropIfExists('paket_booking');
        Schema::dropIfExists('tugas_kadis');
        Schema::dropIfExists('hari_libur');
    }
};