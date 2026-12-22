<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\JenisSurat;
use App\Models\Klasifikasi;
use App\Models\Penandatangan;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\NomorSuratService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(NomorSuratService $service): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@diskominsa.test'],
            ['name' => 'Super Admin Diskominsa', 'password' => Hash::make('Admin#12345'), 'role' => 'super_admin', 'can_backdate' => true],
        );
        $operator = User::query()->updateOrCreate(
            ['email' => 'operator@diskominsa.test'],
            ['name' => 'Admin Operator', 'password' => Hash::make('Operator#12345'), 'role' => 'operator', 'can_backdate' => false],
        );

        $jenisSurat = collect([
            ['Surat Keluar', 'SK'],
            ['Surat Keputusan', 'KEP'],
            ['Surat Edaran', 'SE'],
            ['Surat Tugas', 'ST'],
            ['Nota Dinas', 'ND'],
            ['Undangan', 'UND'],
        ])->map(fn (array $row): JenisSurat => JenisSurat::query()->updateOrCreate(
            ['kode' => $row[1]],
            ['nama' => $row[0], 'format_nomor' => '{klasifikasi}/{urut}/{jenis}/{unit}/{tahun}', 'aktif' => true],
        ));

        $klasifikasi = collect([
            ['000.1', 'Naskah Dinas Umum'],
            ['400.7', 'Komunikasi dan Informatika'],
            ['800.1', 'Kepegawaian'],
        ])->map(fn (array $row): Klasifikasi => Klasifikasi::query()->updateOrCreate(
            ['kode' => $row[0]],
            ['uraian' => $row[1]],
        ));
        $bidang = collect([
            ['Sekretariat', 'SET'],
            ['Bidang Informasi dan Komunikasi Publik', 'IKP'],
            ['Bidang Teknologi Informasi dan Persandian', 'TIKP'],
            ['Bidang Statistik dan Persandian', 'STAT'],
        ])->map(fn (array $row): Bidang => Bidang::query()->updateOrCreate(
            ['kode' => $row[1]],
            ['nama' => $row[0]],
        ));
        $penandatangan = Penandatangan::query()->updateOrCreate(
            ['nip' => '197501012000011001'],
            ['nama' => 'Drs. Budi Santoso', 'jabatan' => 'Kepala Dinas'],
        );

        foreach ([
            'kode_unit' => 'DISKOMINSA',
            'batas_booking_hari' => '3',
            'nama_instansi' => 'Dinas Komunikasi, Informatika dan Persandian',
        ] as $key => $value) {
            Pengaturan::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $admin->id]);
        }

        $perihal = [
            'Koordinasi layanan informasi publik',
            'Permohonan data dukung kegiatan',
            'Pelaksanaan evaluasi sistem informasi',
            'Undangan rapat koordinasi perangkat daerah',
            'Penugasan tim teknis layanan digital',
        ];
        for ($i = 0; $i < 20; $i++) {
            $date = today()->subDays($i);
            $service->terbitkan([
                'jenis_id' => $jenisSurat[$i % $jenisSurat->count()]->id,
                'klasifikasi_id' => $klasifikasi[$i % $klasifikasi->count()]->id,
                'bidang_id' => $bidang[$i % $bidang->count()]->id,
                'penandatangan_id' => $penandatangan->id,
                'nama_pemohon' => ['Ani Rahmawati', 'Dedi Saputra', 'Siti Aminah', 'Rudi Hartono'][$i % 4],
                'perihal' => $perihal[$i % count($perihal)],
                'tujuan' => 'Perangkat Daerah terkait',
                'tgl_surat' => $date->toDateString(),
                'keterangan' => 'Data contoh untuk demonstrasi sistem.',
            ], $admin);
        }

        $service->booking([
            'jenis_id' => $jenisSurat[0]->id,
            'klasifikasi_id' => $klasifikasi[0]->id,
            'bidang_id' => $bidang[0]->id,
            'nama_pemohon' => $operator->name,
            'perihal' => 'Contoh booking menunggu kelengkapan',
            'jumlah' => 1,
        ], $operator);
    }
}
