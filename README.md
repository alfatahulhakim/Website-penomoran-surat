# Sistem Informasi Penomoran Surat Otomatis

Aplikasi internal Diskominsa untuk booking nomor, penerbitan surat, register, audit aktivitas, dan ekspor laporan.

## Persyaratan

- PHP 8.3+ (aplikasi yang tersedia saat ini menggunakan Laravel 13).
- Composer 2.4+.
- Node.js 20.19+ atau 22.12+ dan npm.
- PostgreSQL 14+ untuk lingkungan operasional, dengan ekstensi PHP `pdo_pgsql`.

## Instalasi

1. Buat database PostgreSQL `penomoran_surat` dan akun database aplikasi.
2. Salin `.env.example` sebagai `.env`, lalu isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan `APP_URL`.
3. Pasang dependensi, buat kunci aplikasi, lalu siapkan database dan akun contoh:

   ```powershell
   composer install
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   php artisan key:generate
   php artisan migrate:fresh --seed
   npm install
   npm run build
   ```

4. Jalankan aplikasi dan Vite dalam dua terminal:

   ```powershell
   php artisan serve
   npm run dev
   ```

5. Untuk memproses booking kedaluwarsa otomatis, jalankan scheduler Laravel melalui Task Scheduler Windows setiap menit:

   ```powershell
   php artisan schedule:run
   ```

   Atau gunakan `php artisan schedule:work` saat pengembangan. Perintah yang dijadwalkan adalah `surat:expire-booking` dan berjalan harian.

## Akun awal

| Peran | Email | Kata sandi |
|---|---|---|
| Super Admin | `admin@diskominsa.test` | `Admin#12345` |
| Admin Operator | `operator@diskominsa.test` | `Operator#12345` |

Ganti kedua kata sandi segera saat aplikasi dipasang di lingkungan produksi. Akun internal baru hanya dapat dibuat oleh Super Admin pada menu **Pengguna**. Registrasi publik dinonaktifkan.

## Operasi

- Format nomor mendukung `{klasifikasi}`, `{urut}`, `{jenis}`, `{unit}`, dan `{tahun}`. `{jenis}` (kode pendek jenis surat) tersedia agar nomor antarjenis tetap unik saat counter dimulai dari 1.
- Nomor berurutan per jenis surat per tahun. Counter terkunci menggunakan transaksi database dan `lockForUpdate`, serta diperkuat unique constraint pada nomor lengkap dan pasangan jenis/tahun/urutan.
- Nomor dengan status tidak terpakai, kedaluwarsa, atau dibatalkan tetap tercatat dan tidak dipakai ulang.
- Berkas surat dibatasi PDF maksimal 5 MB dan berada di disk privat. Akses pratinjau/unduh memerlukan login.
- Ekspor register tersedia sebagai Excel dan PDF. Cetak buku agenda mendukung filter bulan atau tahun dengan query `mode=bulan|tahun&tahun=YYYY`.
- Log akses, perubahan surat, lampiran, pengguna, pengaturan, dan master data tersedia untuk Super Admin.
- Login dibatasi oleh limiter Breeze dan masa sesi default adalah 30 menit.

## Asumsi

- Repository awal yang disediakan menggunakan Laravel 13.46, PHP 8.3, Breeze Blade, dan Tailwind 3. Permintaan Laravel 11/PHP 8.2 tidak diterapkan sebagai downgrade agar kerangka proyek yang ada tetap utuh.
- Nilai `urut` dalam pola nomor ditulis sebagai angka biasa tanpa zero-padding; sesuaikan pola jenis surat jika format instansi memerlukan bentuk lain. Kode jenis termasuk di format default untuk memenuhi keunikan global nomor lengkap saat counter terpisah per jenis.
- Hari kerja booking adalah Senin–Jumat; kalender hari libur nasional belum disediakan, jadi tanggal merah selain akhir pekan belum dikecualikan.
- Akun operator contoh diberi kata sandi `Operator#12345`; Super Admin seed memiliki izin backdate.
- Koneksi PostgreSQL menjadi konfigurasi contoh/produksi. Bila ekstensi `pdo_pgsql` belum tersedia, aktifkan pada PHP CLI yang dipakai. Lingkungan pengembangan saat ini memakai SQLite untuk pengujian bila ekstensi PostgreSQL tidak ada.
- Pengujian SQLite memastikan alur, counter dan constraint secara deterministik; validasi perilaku konkurensi lintas koneksi sebaiknya juga dijalankan pada PostgreSQL sebelum produksi.
- Data contoh berisi 20 surat terbit dan 1 booking aktif.
