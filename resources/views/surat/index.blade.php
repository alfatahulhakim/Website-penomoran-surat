<x-layouts.admin title="Register Surat">
    <x-page-header title="Register Surat" description="Temukan, kelola, dan ekspor arsip surat keluar.">
        <x-button size="sm" variant="secondary" :href="route('surat.agenda', ['mode' => 'bulan', 'bulan' => now()->month, 'tahun' => now()->year])"><x-icon name="printer" /> Cetak Buku Agenda</x-button>
        <x-button size="sm" variant="success-outline" :href="route('surat.export.excel', request()->query())"><x-icon name="file" /> Ekspor Excel</x-button>
        <x-button size="sm" variant="danger-outline" :href="route('surat.export.pdf', request()->query())"><x-icon name="download" /> Ekspor PDF</x-button>
    </x-page-header>

    {{-- Filter --}}
    <x-card class="mb-6">
        <form method="GET" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
            <x-input name="q" value="{{ request('q') }}" placeholder="Nomor, perihal, tujuan" class="sm:col-span-2" />

            <x-select name="jenis_id">
                <option value="">Semua jenis</option>
                @foreach($jenisList as $jenis)
                    <option value="{{ $jenis->id }}" @selected(request('jenis_id') == $jenis->id)>{{ $jenis->nama }}</option>
                @endforeach
            </x-select>

            <x-select name="bidang_id">
                <option value="">Semua bidang</option>
                @foreach($bidangList as $bidang)
                    <option value="{{ $bidang->id }}" @selected(request('bidang_id') == $bidang->id)>{{ $bidang->nama }}</option>
                @endforeach
            </x-select>

            <x-select name="status">
                <option value="">Semua status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ str_replace('_', ' ', ucfirst($status->value)) }}</option>
                @endforeach
            </x-select>

            <div class="flex gap-2">
                <x-input type="date" name="dari" value="{{ request('dari') }}" title="Dari tanggal" />
                <x-input type="date" name="sampai" value="{{ request('sampai') }}" title="Sampai tanggal" />
            </div>

            <x-select name="sort" class="xl:col-span-2">
                <option value="created_at" @selected(request('sort') === 'created_at')>Urut: terbaru dibuat</option>
                <option value="tgl_surat" @selected(request('sort') === 'tgl_surat')>Urut: tanggal surat</option>
                <option value="nomor_lengkap" @selected(request('sort') === 'nomor_lengkap')>Urut: nomor</option>
            </x-select>

            <x-select name="direction">
                <option value="desc" @selected(request('direction', 'desc') === 'desc')>Menurun</option>
                <option value="asc" @selected(request('direction') === 'asc')>Menaik</option>
            </x-select>

            <div class="flex gap-2 sm:col-span-2 xl:col-span-3">
                <x-button type="submit">Terapkan Filter</x-button>
                <x-button :href="route('surat.index')" variant="secondary">Reset</x-button>
            </div>
        </form>
    </x-card>

    {{-- Cetak buku agenda --}}
    <x-card title="Cetak Buku Agenda" class="mb-6">
        <form method="GET" action="{{ route('surat.agenda') }}" class="flex flex-wrap items-end gap-3">
            <x-field label="Periode">
                <x-select name="mode">
                    <option value="bulan">Bulanan</option>
                    <option value="tahun">Tahunan</option>
                </x-select>
            </x-field>
            <x-field label="Bulan">
                <x-select name="bulan">
                    @for($month = 1; $month <= 12; $month++)
                        <option value="{{ $month }}" @selected($month === now()->month)>{{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}</option>
                    @endfor
                </x-select>
            </x-field>
            <x-field label="Tahun">
                <x-input name="tahun" type="number" min="2000" max="2100" value="{{ now()->year }}" required class="w-28" />
            </x-field>
            <x-button type="submit">Unduh Buku Agenda PDF</x-button>
        </form>
    </x-card>

    {{-- Tabel register --}}
    <x-table>
        <thead>
            <tr>
                <th>Nomor surat</th>
                <th>Tanggal</th>
                <th>Jenis / bidang</th>
                <th>Pemohon &amp; perihal</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($surat as $item)
                <tr>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('surat.show', $item) }}" class="font-semibold text-primary-700 hover:underline">{{ $item->nomor_lengkap }}</a>
                        @if($item->paketBooking)
                            <div class="mt-1">
                                <span class="rounded-md bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">{{ $item->paketBooking->kode_paket }}</span>
                            </div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">{{ $item->tgl_surat?->format('d/m/Y') ?? '—' }}</td>
                    <td>
                        <div class="text-slate-800">{{ $item->jenis->nama }}</div>
                        <div class="text-xs text-slate-500">{{ $item->bidang->nama }}</div>
                    </td>
                    <td>
                        <div class="font-medium text-slate-800">{{ $item->nama_pemohon }}</div>
                        <div class="max-w-[16rem] truncate text-xs text-slate-500">{{ $item->perihal ?? 'Belum dilengkapi' }}</div>
                        @if($item->penandatangan_pengganti_nama)
                            <div class="text-xs text-amber-600">Plh/Pengganti: {{ $item->penandatangan_pengganti_nama }}</div>
                        @endif
                    </td>
                    <td><x-badge-status :status="$item->status" /></td>
                    <td class="whitespace-nowrap text-right">
                        <x-button size="sm" variant="primary-outline" :href="route('surat.show', $item)">Detail</x-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-500">Tidak ada data surat.</td>
                </tr>
            @endforelse
        </tbody>
    </x-table>

    <div class="mt-4">{{ $surat->links() }}</div>
</x-layouts.admin>
