<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\HariLibur;
use App\Models\JenisSurat;
use App\Models\Klasifikasi;
use App\Models\Penandatangan;
use App\Models\Pengaturan;
use App\Models\TugasKadis;
use App\Services\NomorSuratService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    private const MAP = [
        'jenis-surat' => [JenisSurat::class, ['nama', 'kode', 'format_nomor', 'aktif'], 'Jenis Surat'],
        'klasifikasi' => [Klasifikasi::class, ['kode', 'uraian'], 'Kode Klasifikasi'],
        'bidang' => [Bidang::class, ['nama', 'kode'], 'Bidang / Unit Kerja'],
        'penandatangan' => [Penandatangan::class, ['nama', 'jabatan', 'nip'], 'Pejabat Penandatangan'],
    ];

    public function index(string $type, Request $request): View
    {
        [$model, $fields, $title] = $this->definition($type);
        $records = $model::query()
            ->when($request->filled('q'), function ($query) use ($request, $fields): void {
                $query->where(function ($search) use ($request, $fields): void {
                    foreach (array_filter($fields, fn (string $field): bool => $field !== 'aktif') as $index => $field) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $search->{$method}($field, 'like', '%'.$request->string('q').'%');
                    }
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $hariLibur = HariLibur::orderBy('tanggal', 'desc')->get();
        $tugasKadis = TugasKadis::orderBy('tanggal_mulai', 'desc')->get();

        return view('master.index', compact('type', 'fields', 'title', 'records', 'hariLibur', 'tugasKadis'));
    }

    public function store(string $type, Request $request, NomorSuratService $service): RedirectResponse
    {
        [$model, $fields] = $this->definition($type);
        $data = $this->validated($request, $type, $fields);
        $record = $model::query()->create($data);
        $service->audit($request->user(), 'master_dibuat', null, ['jenis' => $type, 'id' => $record->getKey()]);

        return back()->with('success', 'Data master ditambahkan.');
    }

    public function update(string $type, int $id, Request $request, NomorSuratService $service): RedirectResponse
    {
        [$model, $fields] = $this->definition($type);
        $record = $model::query()->findOrFail($id);
        $data = $this->validated($request, $type, $fields, $id);
        $record->update($data);
        $service->audit($request->user(), 'master_diubah', null, ['jenis' => $type, 'id' => $id]);

        return back()->with('success', 'Data master diperbarui.');
    }

    public function destroy(string $type, int $id, Request $request, NomorSuratService $service): RedirectResponse
    {
        [$model] = $this->definition($type);
        $record = $model::query()->findOrFail($id);
        $record->delete();
        $service->audit($request->user(), 'master_dihapus', null, ['jenis' => $type, 'id' => $id]);

        return back()->with('success', 'Data master dihapus.');
    }

    // --- HARI LIBUR / TANGGAL MERAH ---
    public function storeHariLibur(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'unique:hari_libur,tanggal'],
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:nasional,cuti_bersama'],
        ]);

        HariLibur::create($validated);

        return back()->with('success', 'Tanggal merah / hari libur berhasil ditambahkan.');
    }

    public function destroyHariLibur(HariLibur $hariLibur): RedirectResponse
    {
        $hariLibur->delete();

        return back()->with('success', 'Data hari libur berhasil dihapus.');
    }

    // --- TUGAS KADIS (ST) & NOTA DINAS ---
    public function storeTugasKadis(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_st' => ['required', 'string', 'max:100'],
            'tanggal_st' => ['required', 'date'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'keperluan_st' => ['nullable', 'string', 'max:255'],
            'nomor_nd' => ['nullable', 'string', 'max:100'],
            'tanggal_nd' => ['nullable', 'date'],
            'nd_mulai' => ['nullable', 'date'],
            'nd_selesai' => ['nullable', 'date', 'after_or_equal:nd_mulai'],
            'pejabat_pengganti_nama' => ['nullable', 'string', 'max:150'],
            'pejabat_pengganti_nip' => ['nullable', 'string', 'max:50'],
            'pejabat_pengganti_jabatan' => ['nullable', 'string', 'max:150'],
        ]);

        TugasKadis::create($validated);

        return back()->with('success', 'Jadwal Tugas Kadis (ST) & Nota Dinas berhasil disimpan.');
    }

    public function destroyTugasKadis(TugasKadis $tugasKadis): RedirectResponse
    {
        $tugasKadis->delete();

        return back()->with('success', 'Jadwal Tugas Kadis berhasil dihapus.');
    }

    public function settings(): View
    {
        $settings = [
            'kode_unit' => setting('kode_unit', 'DISKOMINSA'),
            'batas_booking_hari' => setting('batas_booking_hari', '3'),
            'nama_instansi' => setting('nama_instansi', 'Dinas Komunikasi, Informatika dan Persandian'),
        ];

        return view('master.settings', compact('settings'));
    }

    public function saveSettings(Request $request, NomorSuratService $service): RedirectResponse
    {
        $data = $request->validate([
            'kode_unit' => ['required', 'string', 'max:30'],
            'batas_booking_hari' => ['required', 'integer', 'between:1,30'],
            'nama_instansi' => ['required', 'string', 'max:255'],
        ]);
        foreach ($data as $key => $value) {
            Pengaturan::query()->updateOrCreate(['key' => $key], ['value' => (string) $value, 'updated_by' => $request->user()->id]);
        }
        $service->audit($request->user(), 'pengaturan_diubah', null, $data);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    /**
     * @return array{class-string<Model>, list<string>, string}
     */
    private function definition(string $type): array
    {
        abort_unless(isset(self::MAP[$type]), 404);

        return self::MAP[$type];
    }

    /**
     * @param list<string> $fields
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $type, array $fields, ?int $ignoreId = null): array
    {
        $unique = static fn (string $table, string $column): string => 'unique:'.$table.','.$column.($ignoreId ? ','.$ignoreId : '');
        $rules = match ($type) {
            'jenis-surat' => [
                'nama' => ['required', 'string', 'max:255', $unique('jenis_surat', 'nama')],
                'kode' => ['required', 'string', 'max:30', $unique('jenis_surat', 'kode')],
                'format_nomor' => ['required', 'string', 'max:255'],
                'aktif' => ['sometimes', 'boolean'],
            ],
            'klasifikasi' => [
                'kode' => ['required', 'string', 'max:50', $unique('klasifikasi', 'kode')],
                'uraian' => ['required', 'string', 'max:255'],
            ],
            'bidang' => [
                'nama' => ['required', 'string', 'max:255', $unique('bidang', 'nama')],
                'kode' => ['required', 'string', 'max:30', $unique('bidang', 'kode')],
            ],
            default => [
                'nama' => ['required', 'string', 'max:255'],
                'jabatan' => ['required', 'string', 'max:255'],
                'nip' => ['nullable', 'string', 'max:30', $unique('penandatangan', 'nip')],
            ],
        };
        $data = $request->validate($rules);

        if ($type === 'jenis-surat') {
            $data['aktif'] = $request->boolean('aktif');
        }

        return array_intersect_key($data, array_flip($fields));
    }
}