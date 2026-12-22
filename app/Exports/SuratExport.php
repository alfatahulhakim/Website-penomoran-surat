<?php

namespace App\Exports;

use App\Models\Surat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SuratExport implements FromCollection, WithHeadings
{
    /**
     * @param Builder<Surat> $query
     */
    public function __construct(private readonly Builder $query)
    {
    }

    public function collection(): Collection
    {
        return $this->query->with(['jenis', 'bidang'])->get()->map(fn (Surat $surat): array => [
            $surat->nomor_lengkap,
            $surat->tgl_surat?->format('d-m-Y'),
            $surat->jenis->nama,
            $surat->bidang->nama,
            $surat->nama_pemohon,
            $surat->perihal,
            $surat->tujuan,
            $surat->status->value,
        ]);
    }

    public function headings(): array
    {
        return ['Nomor Surat', 'Tanggal', 'Jenis', 'Bidang', 'Pemohon', 'Perihal', 'Tujuan', 'Status'];
    }
}
