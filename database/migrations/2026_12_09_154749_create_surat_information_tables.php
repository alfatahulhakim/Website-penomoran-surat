<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_surat', function (Blueprint $table): void {
            $table->id();
            $table->string('nama')->unique();
            $table->string('kode', 30)->unique();
            $table->string('format_nomor')->default('{klasifikasi}/{urut}/{jenis}/{unit}/{tahun}');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('klasifikasi', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('uraian');
            $table->timestamps();
        });

        Schema::create('bidang', function (Blueprint $table): void {
            $table->id();
            $table->string('nama')->unique();
            $table->string('kode', 30)->unique();
            $table->timestamps();
        });

        Schema::create('penandatangan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('jabatan');
            $table->string('nip', 30)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('counter_nomor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jenis_id')->constrained('jenis_surat')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
            $table->unique(['jenis_id', 'tahun']);
        });

        Schema::create('surat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jenis_id')->constrained('jenis_surat')->restrictOnDelete();
            $table->foreignId('klasifikasi_id')->constrained('klasifikasi')->restrictOnDelete();
            $table->foreignId('bidang_id')->constrained('bidang')->restrictOnDelete();
            $table->foreignId('penandatangan_id')->nullable()->constrained('penandatangan')->nullOnDelete();
            $table->unsignedInteger('no_urut');
            $table->unsignedSmallInteger('tahun');
            $table->string('nomor_lengkap')->unique();
            $table->string('status', 30)->index();
            $table->string('nama_pemohon');
            $table->string('perihal')->nullable();
            $table->text('tujuan')->nullable();
            $table->dateTime('tgl_booking')->nullable();
            $table->dateTime('batas_booking')->nullable()->index();
            $table->date('tgl_surat')->nullable()->index();
            $table->text('alasan_backdate')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->text('alasan_lepas')->nullable();
            $table->string('file_path')->nullable();
            $table->text('keterangan')->nullable();
            $table->uuid('batch_booking')->nullable()->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['jenis_id', 'tahun', 'no_urut']);
            $table->index(['status', 'tgl_surat']);
            $table->index(['bidang_id', 'tgl_surat']);
        });

        Schema::create('riwayat_status', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('surat_id')->constrained('surat')->cascadeOnDelete();
            $table->string('status_sebelum')->nullable();
            $table->string('status_sesudah', 30);
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['surat_id', 'created_at']);
        });

        Schema::create('log_aktivitas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 100)->index();
            $table->foreignId('surat_id')->nullable()->constrained('surat')->nullOnDelete();
            $table->json('detail')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('waktu')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('surat');
        Schema::dropIfExists('counter_nomor');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('penandatangan');
        Schema::dropIfExists('bidang');
        Schema::dropIfExists('klasifikasi');
        Schema::dropIfExists('jenis_surat');
    }
};
