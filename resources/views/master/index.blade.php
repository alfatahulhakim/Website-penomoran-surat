<x-layouts.admin :title="$title">
    @php($urls = ['jenis-surat' => 'Jenis Surat', 'klasifikasi' => 'Kode Klasifikasi', 'bidang' => 'Bidang / Unit Kerja', 'penandatangan' => 'Pejabat Penandatangan'])

    <x-page-header :title="$title" description="Kelola struktur data yang digunakan di seluruh register surat.">
        @foreach($urls as $key => $label)
            <a href="{{ route('master.index', $key) }}"
               @class([
                   'rounded-lg border px-3 py-2 text-xs font-medium transition',
                   'border-primary-600 bg-primary-50 text-primary-700' => $type === $key,
                   'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $type !== $key,
               ])
               @if($type === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </x-page-header>

    <x-card title="Tambah data" class="mb-6">
        <form method="POST" action="{{ route('master.store', $type) }}" class="grid gap-4 md:grid-cols-4">
            @csrf
            @foreach($fields as $field)
                @if($field === 'aktif')
                    <label class="flex items-center gap-2 self-center text-sm text-slate-700">
                        <input type="checkbox" name="aktif" value="1" checked class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Aktif
                    </label>
                @else
                    <x-field :label="ucfirst(str_replace('_', ' ', $field))">
                        <x-input :name="$field" :value="$field === 'format_nomor' ? '{klasifikasi}/{urut}/{jenis}/{unit}/{tahun}' : null" :required="$field !== 'nip'" />
                    </x-field>
                @endif
            @endforeach
            <div class="self-end"><x-button type="submit"><x-icon name="plus" /> Tambah</x-button></div>
        </form>
    </x-card>

    <form method="GET" class="mb-6 flex gap-2">
        <x-input name="q" value="{{ request('q') }}" placeholder="Cari data master..." class="max-w-sm" />
        <x-button type="submit" variant="secondary"><x-icon name="search" /> Cari</x-button>
    </form>

    <div class="space-y-3">
        @forelse($records as $record)
            <x-card>
                <div class="grid items-end gap-4 md:grid-cols-6">
                    <form method="POST" action="{{ route('master.update', [$type, $record->id]) }}" id="update-{{ $record->id }}" class="contents">
                        @csrf @method('PUT')
                        @foreach($fields as $field)
                            @if($field === 'aktif')
                                <label class="flex items-center gap-2 pb-2 text-sm text-slate-700">
                                    <input type="checkbox" name="aktif" value="1" @checked($record->aktif) class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Aktif
                                </label>
                            @else
                                <x-field :label="ucfirst(str_replace('_', ' ', $field))">
                                    <x-input :name="$field" :value="$record->{$field}" :required="$field !== 'nip'" />
                                </x-field>
                            @endif
                        @endforeach
                    </form>
                    <div class="flex gap-2">
                        <x-button type="submit" form="update-{{ $record->id }}" variant="secondary">Simpan</x-button>
                        <form method="POST" action="{{ route('master.destroy', [$type, $record->id]) }}" onsubmit="return confirm('Hapus data master ini?')">
                            @csrf @method('DELETE')
                            <x-button type="submit" variant="danger-outline">Hapus</x-button>
                        </form>
                    </div>
                </div>
            </x-card>
        @empty
            <x-card><p class="text-center text-sm text-slate-500">Belum ada data master.</p></x-card>
        @endforelse
    </div>

    <div class="mt-5">{{ $records->links() }}</div>

    {{-- Hari libur nasional & cuti bersama --}}
    <x-card title="Hari libur nasional &amp; cuti bersama" class="mt-10">
        <form action="{{ route('master.hari-libur.store') }}" method="POST" class="mb-6 grid gap-4 md:grid-cols-4">
            @csrf
            <x-field label="Tanggal"><x-input type="date" name="tanggal" required /></x-field>
            <x-field label="Jenis libur">
                <x-select name="jenis">
                    <option value="nasional">Hari Libur Nasional</option>
                    <option value="cuti_bersama">Cuti Bersama</option>
                </x-select>
            </x-field>
            <x-field label="Keterangan"><x-input name="keterangan" placeholder="Contoh: Tahun Baru Masehi" required /></x-field>
            <div class="flex items-end"><x-button type="submit" class="w-full"><x-icon name="plus" /> Tambah tanggal merah</x-button></div>
        </form>

        <x-table class="shadow-none">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($hariLibur as $libur)
                    <tr>
                        <td class="font-medium text-red-600">{{ $libur->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $libur->jenis === 'nasional' ? 'Libur Nasional' : 'Cuti Bersama' }}</td>
                        <td>{{ $libur->keterangan }}</td>
                        <td class="text-right">
                            <form action="{{ route('master.hari-libur.destroy', $libur) }}" method="POST" onsubmit="return confirm('Hapus tanggal libur ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada data tanggal merah.</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>

    {{-- Tugas Kadis (ST) & nota dinas pelimpahan --}}
    <x-card title="Tugas Kadis (ST / dinas luar) &amp; nota dinas pelimpahan" class="mt-6">
        <form action="{{ route('master.tugas-kadis.store') }}" method="POST" class="mb-6 space-y-5">
            @csrf
            <div class="grid gap-5 lg:grid-cols-2">
                <fieldset class="space-y-3 rounded-xl border border-amber-200 bg-amber-50/50 p-4">
                    <legend class="px-1 text-sm font-semibold text-amber-800">1. Data Surat Tugas (ST) Kadis</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <x-field label="Nomor ST *"><x-input name="nomor_st" required /></x-field>
                        <x-field label="Tanggal ST *"><x-input type="date" name="tanggal_st" required /></x-field>
                        <x-field label="Mulai DL *"><x-input type="date" name="tanggal_mulai" required /></x-field>
                        <x-field label="Selesai DL *"><x-input type="date" name="tanggal_selesai" required /></x-field>
                    </div>
                    <x-field label="Keperluan / tujuan DL"><x-input name="keperluan_st" /></x-field>
                </fieldset>

                <fieldset class="space-y-3 rounded-xl border border-primary-200 bg-primary-50/50 p-4">
                    <legend class="px-1 text-sm font-semibold text-primary-800">2. Data Nota Dinas (ND) pejabat pengganti</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <x-field label="Nomor nota dinas"><x-input name="nomor_nd" /></x-field>
                        <x-field label="Tanggal ND"><x-input type="date" name="tanggal_nd" /></x-field>
                        <x-field label="Berlaku dari"><x-input type="date" name="nd_mulai" /></x-field>
                        <x-field label="Berlaku sampai"><x-input type="date" name="nd_selesai" /></x-field>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-field label="Nama pengganti"><x-input name="pejabat_pengganti_nama" placeholder="Nama lengkap" /></x-field>
                        <x-field label="NIP"><x-input name="pejabat_pengganti_nip" /></x-field>
                        <x-field label="Jabatan"><x-input name="pejabat_pengganti_jabatan" placeholder="Plh. Kadis / Sekdis" /></x-field>
                    </div>
                </fieldset>
            </div>

            <div class="flex justify-end">
                <x-button type="submit">Simpan jadwal ST &amp; nota dinas</x-button>
            </div>
        </form>

        <x-table class="shadow-none">
            <thead>
                <tr>
                    <th>No. ST Kadis</th>
                    <th>Rentang tanggal DL</th>
                    <th>No. nota dinas</th>
                    <th>Pejabat pengganti</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tugasKadis as $st)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $st->nomor_st }}</td>
                        <td>{{ $st->tanggal_mulai->format('d/m/Y') }} - {{ $st->tanggal_selesai->format('d/m/Y') }}</td>
                        <td>{{ $st->nomor_nd ?? '-' }}</td>
                        <td>
                            @if($st->pejabat_pengganti_nama)
                                {{ $st->pejabat_pengganti_nama }} <span class="text-xs text-slate-500">({{ $st->pejabat_pengganti_jabatan }})</span>
                            @else
                                <span class="text-slate-400">Tidak ada pelimpahan</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <form action="{{ route('master.tugas-kadis.destroy', $st) }}" method="POST" onsubmit="return confirm('Hapus jadwal ST ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada data Tugas Kadis (ST).</td></tr>
                @endforelse
            </tbody>
        </x-table>
    </x-card>
</x-layouts.admin>
