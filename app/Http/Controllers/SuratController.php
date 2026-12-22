<?php

namespace App\Http\Controllers;

use App\Enums\SuratStatus;
use App\Exports\SuratExport;
use App\Http\Requests\BookingSuratRequest;
use App\Http\Requests\BuatSuratRequest;
use App\Http\Requests\LengkapiSuratRequest;
use App\Http\Requests\PerubahanStatusSuratRequest;
use App\Models\Bidang;
use App\Models\HariLibur;
use App\Models\JenisSurat;
use App\Models\Klasifikasi;
use App\Models\PaketBooking;
use App\Models\Penandatangan;
use App\Models\Surat;
use App\Models\TugasKadis;
use App\Services\BookingRuleService;
use App\Services\NomorSuratService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;
use RuntimeException;

class SuratController extends Controller
{
    public function index(Request $request): View
    {
        $surat = $this->filteredQuery($request)
            ->with(['jenis', 'bidang', 'paketBooking'])
            ->orderBy(
                in_array($request->input('sort'), ['created_at', 'tgl_surat', 'nomor_lengkap'], true) ? $request->input('sort') : 'created_at',
                $request->input('direction') === 'asc' ? 'asc' : 'desc',
            )
            ->paginate(15)
            ->withQueryString();

        return view('surat.index', [
            'surat' => $surat,
            'jenisList' => JenisSurat::query()->orderBy('nama')->get(),
            'bidangList' => Bidang::query()->orderBy('nama')->get(),
            'statuses' => SuratStatus::cases(),
        ]);
    }

    public function bookings(): View
    {
        $surat = Surat::query()
            ->where('status', SuratStatus::Dibooking)
            ->with(['jenis', 'bidang', 'paketBooking', 'tugasKadis'])
            ->orderBy('batas_booking')
            ->paginate(15);

        return view('surat.bookings', compact('surat'));
    }

    public function create(): View
    {
        return $this->formView('terbit');
    }

    public function createBooking(): View
    {
        return $this->formView('booking');
    }

    public function book(BookingSuratRequest $request, NomorSuratService $service, BookingRuleService $ruleService): RedirectResponse
    {
        $data = $request->validated();

        if ($data['mode_booking'] === 'paket') {
            foreach ($data['items'] as $item) {
                $ruleService->pastikanHariKerja($item['tgl_surat']);
                $this->authorizeBackdate($request, [
                    'tgl_surat' => $item['tgl_surat'],
                    'alasan_backdate' => $data['alasan_backdate'] ?? null,
                ]);
            }

            $catatanKadis = [];
            $totalBooked = DB::transaction(function () use ($data, $request, $service, $ruleService, &$catatanKadis): int {
                $paket = PaketBooking::create([
                    'kode_paket' => $ruleService->generateKodePaket(),
                    'nama_paket' => $data['nama_paket'],
                    'bidang_id' => $data['bidang_id'],
                    'nama_pemohon' => $data['nama_pemohon'],
                    'user_id' => $request->user()->id,
                ]);

                $count = 0;
                foreach ($data['items'] as $item) {
                    $tugasKadis = ! empty($item['penandatangan_id'])
                        ? $ruleService->cekStatusKadis((int) $item['penandatangan_id'], $item['tgl_surat'])
                        : null;

                    if ($tugasKadis) {
                        $catatanKadis[$tugasKadis->nomor_st] = $tugasKadis->nomor_st;
                    }

                    $metaItem = [
                        'tgl_surat' => $item['tgl_surat'],
                        'penandatangan_id' => $item['penandatangan_id'] ?? null,
                        'tugas_kadis_id' => $tugasKadis?->id,
                        'penandatangan_pengganti_nama' => $tugasKadis?->pejabat_pengganti_nama,
                        'penandatangan_pengganti_jabatan' => $tugasKadis?->pejabat_pengganti_jabatan,
                        'alasan_backdate' => \Illuminate\Support\Carbon::parse($item['tgl_surat'])->isBefore(today())
                            ? ($data['alasan_backdate'] ?? null)
                            : null,
                    ];

                    $payload = array_merge($metaItem, [
                        'jenis_id' => $item['jenis_id'],
                        'klasifikasi_id' => $item['klasifikasi_id'],
                        'bidang_id' => $data['bidang_id'],
                        'nama_pemohon' => $data['nama_pemohon'],
                        'perihal' => $item['perihal'],
                        'jumlah' => 1,
                    ]);

                    $created = $service->booking($payload, $request->user());
                    foreach ($created as $suratItem) {
                        $suratItem->update(array_merge($metaItem, ['paket_booking_id' => $paket->id]));
                        $count++;
                    }
                }

                return $count;
            });

            $pesan = $totalBooked.' nomor dalam paket berhasil dibooking.';
            if (! empty($catatanKadis)) {
                $pesan .= ' Catatan: Kadis sedang Dinas Luar (ST '.implode(', ', $catatanKadis).') pada salah satu tanggal surat.';
            }

            return redirect()->route('surat.bookings')->with('success', $pesan);
        }

        // MODE SATUAN
        $ruleService->pastikanHariKerja($data['tgl_surat']);
        $this->authorizeBackdate($request, $data);

        $tugasKadis = ! empty($data['penandatangan_id'])
            ? $ruleService->cekStatusKadis((int) $data['penandatangan_id'], $data['tgl_surat'])
            : null;

        $metaKadis = [
            'tgl_surat' => $data['tgl_surat'],
            'penandatangan_id' => $data['penandatangan_id'] ?? null,
            'tugas_kadis_id' => $tugasKadis?->id,
            'penandatangan_pengganti_nama' => $tugasKadis?->pejabat_pengganti_nama,
            'penandatangan_pengganti_jabatan' => $tugasKadis?->pejabat_pengganti_jabatan,
        ];

        $totalBooked = DB::transaction(function () use ($data, $request, $service, $metaKadis): int {
            $items = $service->booking($data, $request->user());
            foreach ($items as $suratItem) {
                $suratItem->update($metaKadis);
            }

            return count($items);
        });

        $pesan = $totalBooked.' nomor berhasil dibooking.';
        if ($tugasKadis) {
            $pesan .= " Catatan: Kadis sedang Dinas Luar (ST {$tugasKadis->nomor_st}) pada tanggal tersebut.";
        }

        return redirect()->route('surat.bookings')->with('success', $pesan);
    }

    public function store(BuatSuratRequest $request, NomorSuratService $service, BookingRuleService $ruleService): RedirectResponse
    {
        $data = $request->validated();
        if (! empty($data['tgl_surat'])) {
            $ruleService->pastikanHariKerja($data['tgl_surat']);
        }
        $this->authorizeBackdate($request, $data);

        $tugasKadis = (! empty($data['penandatangan_id']) && ! empty($data['tgl_surat']))
            ? $ruleService->cekStatusKadis((int) $data['penandatangan_id'], $data['tgl_surat'])
            : null;

        $data['file_path'] = $request->hasFile('file') ? $request->file('file')->store('surat', 'local') : null;
        unset($data['file']);
        $surat = $service->terbitkan($data, $request->user());

        if ($tugasKadis) {
            $surat->update([
                'tugas_kadis_id' => $tugasKadis->id,
                'penandatangan_pengganti_nama' => $tugasKadis->pejabat_pengganti_nama,
                'penandatangan_pengganti_jabatan' => $tugasKadis->pejabat_pengganti_jabatan,
            ]);
        }

        return redirect()->route('surat.show', $surat)->with('success', 'Nomor surat berhasil diterbitkan.');
    }

    public function show(Surat $surat): View
    {
        $surat->load(['jenis', 'klasifikasi', 'bidang', 'penandatangan', 'paketBooking', 'tugasKadis', 'riwayat.user']);

        return view('surat.show', compact('surat'));
    }

    public function complete(LengkapiSuratRequest $request, Surat $surat, NomorSuratService $service, BookingRuleService $ruleService): RedirectResponse
    {
        abort_unless($surat->status === SuratStatus::Dibooking, 422, 'Hanya booking aktif yang dapat dilengkapi.');
        $data = $request->validated();
        if (! empty($data['tgl_surat'])) {
            $ruleService->pastikanHariKerja($data['tgl_surat']);
        }
        $this->authorizeBackdate($request, $data);
        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('surat', 'local');
        }
        unset($data['file']);
        $service->lengkapi($surat, $data, $request->user());

        return redirect()->route('surat.show', $surat)->with('success', 'Data surat berhasil dilengkapi.');
    }

    public function release(PerubahanStatusSuratRequest $request, Surat $surat, NomorSuratService $service): RedirectResponse
    {
        abort_unless($surat->status === SuratStatus::Dibooking, 422, 'Hanya booking aktif yang dapat dilepas.');
        $service->ubahStatus($surat, SuratStatus::TidakTerpakai, $request->validated('alasan'), $request->user());

        return back()->with('success', 'Nomor dilepas dan tidak akan digunakan kembali.');
    }

    public function cancel(PerubahanStatusSuratRequest $request, Surat $surat, NomorSuratService $service): RedirectResponse
    {
        abort_unless($surat->status === SuratStatus::Terbit, 422, 'Hanya surat terbit yang dapat dibatalkan.');
        $service->ubahStatus($surat, SuratStatus::Dibatalkan, $request->validated('alasan'), $request->user());

        return back()->with('success', 'Nomor surat berhasil dibatalkan.');
    }

    public function edit(Surat $surat): View
    {
        $this->authorize('update', $surat);

        return view('surat.edit', [
            'surat' => $surat->load(['jenis', 'klasifikasi', 'bidang', 'penandatangan']),
            'penandatanganList' => Penandatangan::query()->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Surat $surat, NomorSuratService $service, BookingRuleService $ruleService): RedirectResponse
    {
        $this->authorize('update', $surat);
        $data = $request->validate([
            'perihal' => ['required', 'string', 'max:500'],
            'tujuan' => ['nullable', 'string', 'max:2000'],
            'tgl_surat' => ['nullable', 'date'],
            'penandatangan_id' => ['nullable', 'exists:penandatangan,id'],
            'nama_pemohon' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);
        if (! empty($data['tgl_surat'])) {
            $ruleService->pastikanHariKerja($data['tgl_surat']);
            if (\Illuminate\Support\Carbon::parse($data['tgl_surat'])->isBefore(today())) {
                abort_unless($request->user()->isSuperAdmin() || $request->user()->can_backdate, 403);
                $request->validate(['alasan_backdate' => ['required', 'string', 'max:2000']]);
                $data['alasan_backdate'] = $request->input('alasan_backdate');
            }
        }

        if ($request->hasFile('file')) {
            if ($surat->file_path !== null) {
                $this->deleteStoredFile($surat->file_path);
                $service->audit($request->user(), 'file_surat_dihapus', $surat);
            }
            $data['file_path'] = $request->file('file')->store('surat', 'local');
        }
        unset($data['file']);
        $surat->fill($data);
        $surat->updated_by = $request->user()->id;
        $surat->save();
        $service->audit($request->user(), 'surat_diubah', $surat, ['field' => array_keys($data)]);

        return redirect()->route('surat.show', $surat)->with('success', 'Data surat berhasil diperbarui.');
    }

    public function deleteFile(Surat $surat, Request $request, NomorSuratService $service): RedirectResponse
    {
        abort_unless($surat->file_path !== null, 404);
        $this->deleteStoredFile($surat->file_path);
        $surat->update(['file_path' => null, 'updated_by' => $request->user()->id]);
        $service->audit($request->user(), 'file_surat_dihapus', $surat);

        return back()->with('success', 'Lampiran PDF dihapus.');
    }

    public function destroy(Surat $surat, NomorSuratService $service): RedirectResponse
    {
        $this->authorize('delete', $surat);
        $service->audit(request()->user(), 'surat_dihapus', $surat, ['nomor' => $surat->nomor_lengkap]);
        $surat->delete();

        return redirect()->route('surat.index')->with('success', 'Data surat dihapus; nomor tetap tersimpan pada counter.');
    }

    public function preview(Surat $surat): StreamedResponse
    {
        abort_unless($surat->file_path && Storage::disk('local')->exists($surat->file_path), 404);

        return Storage::disk('local')->response($surat->file_path, basename($surat->file_path), ['Content-Type' => 'application/pdf']);
    }

    public function download(Surat $surat): StreamedResponse
    {
        abort_unless($surat->file_path && Storage::disk('local')->exists($surat->file_path), 404);

        return Storage::disk('local')->download($surat->file_path, str_replace('/', '-', $surat->nomor_lengkap).'.pdf');
    }

    public function exportExcel(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return Excel::download(new SuratExport($this->filteredQuery($request)), 'register-surat.xlsx');
    }

    public function exportPdf(Request $request): \Illuminate\Http\Response
    {
        $surat = $this->filteredQuery($request)->with(['jenis', 'bidang'])->get();

        return Pdf::loadView('surat.export-pdf', compact('surat'))->setPaper('a4', 'landscape')->download('register-surat.pdf');
    }

    public function agenda(Request $request): \Illuminate\Http\Response
    {
        $data = $request->validate([
            'mode' => ['required', 'in:bulan,tahun'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $query = Surat::query()->where('status', SuratStatus::Terbit)->with(['jenis', 'bidang'])->whereYear('tgl_surat', $data['tahun']);
        if ($data['mode'] === 'bulan') {
            $query->whereMonth('tgl_surat', $data['bulan'] ?? now()->month);
        }
        $surat = $query->orderBy('tgl_surat')->orderBy('no_urut')->get();

        return Pdf::loadView('surat.agenda', compact('surat', 'data'))->setPaper('a4', 'landscape')->download('buku-agenda.pdf');
    }

    private function formView(string $mode): View
    {
        return view('surat.create', [
            'mode' => $mode,
            'jenisList' => JenisSurat::query()->where('aktif', true)->orderBy('nama')->get(),
            'klasifikasiList' => Klasifikasi::query()->orderBy('kode')->get(),
            'bidangList' => Bidang::query()->orderBy('nama')->get(),
            'penandatanganList' => Penandatangan::query()->orderBy('nama')->get(),
            'hariLiburDates' => HariLibur::query()
                ->get()
                ->mapWithKeys(fn ($h) => [$h->tanggal->toDateString() => $h->keterangan])
                ->toArray(),
            'tugasKadisList' => TugasKadis::query()->get()->map(fn ($t) => [
                'nomor_st' => $t->nomor_st,
                'mulai' => $t->tanggal_mulai->toDateString(),
                'selesai' => $t->tanggal_selesai->toDateString(),
                'keperluan' => $t->keperluan_st,
                'nomor_nd' => $t->nomor_nd,
                'pengganti_nama' => $t->pejabat_pengganti_nama,
                'pengganti_jabatan' => $t->pejabat_pengganti_jabatan,
            ])->toArray(),
        ]);
    }

    private function authorizeBackdate(Request $request, array $data): void
    {
        if (! isset($data['tgl_surat']) || ! \Illuminate\Support\Carbon::parse($data['tgl_surat'])->isBefore(today())) {
            return;
        }

        abort_unless($request->user()->isSuperAdmin() || $request->user()->can_backdate, 403, 'Anda tidak memiliki izin untuk tanggal mundur.');
        validator($data, ['alasan_backdate' => ['required', 'string', 'max:2000']])->validate();
    }

    private function deleteStoredFile(string $path): void
    {
        if (! Storage::disk('local')->delete($path)) {
            throw new RuntimeException('File PDF tidak berhasil dihapus dari penyimpanan.');
        }
    }

    /**
     * @return Builder<Surat>
     */
    private function filteredQuery(Request $request): Builder
    {
        return Surat::query()
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(fn (Builder $search): Builder => $search
                    ->where('nomor_lengkap', 'like', $term)
                    ->orWhere('perihal', 'like', $term)
                    ->orWhere('tujuan', 'like', $term));
            })
            ->when($request->filled('jenis_id'), fn (Builder $query): Builder => $query->where('jenis_id', $request->integer('jenis_id')))
            ->when($request->filled('bidang_id'), fn (Builder $query): Builder => $query->where('bidang_id', $request->integer('bidang_id')))
            ->when($request->filled('status'), fn (Builder $query): Builder => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('dari'), fn (Builder $query): Builder => $query->whereDate('tgl_surat', '>=', $request->date('dari')))
            ->when($request->filled('sampai'), fn (Builder $query): Builder => $query->whereDate('tgl_surat', '<=', $request->date('sampai')));
    }
}