<x-layouts.admin title="Dashboard">
    {{-- Sambutan --}}
    <x-card class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">Selamat datang, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mt-1 text-sm text-slate-500">Ringkasan surat terbit dan booking yang masih aktif.</p>
                <p class="mt-1 text-xs text-slate-400">{{ now()->translatedFormat('l, d F Y') }}, {{ now()->format('H:i') }} WIB</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button :href="route('surat.create')"><x-icon name="send" /> Terbitkan Surat</x-button>
                <x-button :href="route('surat.booking.create')" variant="primary-outline"><x-icon name="bookmark" /> Booking Nomor</x-button>
            </div>
        </div>
    </x-card>

    {{-- Statistik ringkas --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['Surat hari ini', $stats['today'], false],
            ['Surat bulan ini', $stats['month'], false],
            ['Surat tahun ini', $stats['year'], false],
            ['Booking aktif', $stats['bookings'], true],
        ] as [$label, $value, $highlight])
            <x-card>
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p @class(['mt-2 text-3xl font-semibold tracking-tight', 'text-primary-600' => $highlight, 'text-slate-900' => ! $highlight])>{{ $value }}</p>
            </x-card>
        @endforeach
    </div>

    {{-- Grafik --}}
    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <x-card title="Surat keluar per jenis">
            <p class="-mt-1 mb-4 text-xs text-slate-500">Distribusi surat terbit pada tahun {{ now()->year }}</p>
            <div class="relative h-64">
                <canvas id="jenisChart" data-chart="bar" data-labels='@json($byKind->pluck("nama"))' data-values='@json($byKind->pluck("total"))' aria-label="Grafik jumlah surat berdasarkan jenis"></canvas>
            </div>
        </x-card>
        <x-card title="Aktivitas per bidang">
            <p class="-mt-1 mb-4 text-xs text-slate-500">Surat yang diterbitkan masing-masing bidang</p>
            <div class="relative h-64">
                <canvas id="bidangChart" data-chart="line" data-labels='@json($byField->pluck("nama"))' data-values='@json($byField->pluck("total"))' aria-label="Grafik jumlah surat berdasarkan bidang"></canvas>
            </div>
        </x-card>
    </div>

    {{-- Surat terbaru & booking mendekati tenggat --}}
    <div class="grid gap-4 xl:grid-cols-3">
        <x-card title="Surat terbaru" :padded="false" class="xl:col-span-2">
            <x-slot:actions>
                <a href="{{ route('surat.index') }}" class="text-sm font-medium text-primary-700 hover:underline">Lihat register</a>
            </x-slot:actions>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm [&_thead]:bg-slate-50 [&_thead]:text-xs [&_thead]:text-slate-500 [&_th]:px-5 [&_th]:py-3 [&_th]:font-semibold [&_td]:px-5 [&_td]:py-3 [&_tbody_tr]:border-t [&_tbody_tr]:border-slate-100">
                    <thead>
                        <tr>
                            <th>Nomor surat</th>
                            <th>Jenis / bidang</th>
                            <th>Perihal</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $item)
                            <tr>
                                <td>
                                    <a class="font-semibold text-primary-700 hover:underline" href="{{ route('surat.show', $item) }}">{{ $item->nomor_lengkap }}</a>
                                </td>
                                <td>
                                    <div class="text-slate-800">{{ $item->jenis->nama }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->bidang->nama }}</div>
                                </td>
                                <td class="max-w-[14rem] truncate">{{ $item->perihal }}</td>
                                <td class="whitespace-nowrap">{{ $item->tgl_surat?->format('d M Y') }}</td>
                                <td><x-badge-status :status="$item->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500">Belum ada surat yang terbit. Buat nomor surat pertama Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Booking mendekati tenggat" :padded="false">
            <x-slot:actions>
                <a href="{{ route('surat.bookings') }}" class="text-sm font-medium text-primary-700 hover:underline">Lihat semua</a>
            </x-slot:actions>
            <ul class="divide-y divide-slate-100">
                @forelse($nearExpiry as $item)
                    @php($urgent = $item->batas_booking?->isPast())
                    <li>
                        <a href="{{ route('surat.show', $item) }}" class="flex items-start justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $item->nomor_lengkap }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $item->nama_pemohon }} - {{ $item->jenis->nama }}</p>
                            </div>
                            <span @class([
                                'shrink-0 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
                                'bg-red-50 text-red-700 ring-red-600/20' => $urgent,
                                'bg-amber-50 text-amber-700 ring-amber-600/20' => ! $urgent,
                            ])>{{ $urgent ? 'Lewat tenggat' : $item->batas_booking?->diffForHumans() }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada booking yang mendekati tenggat.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-layouts.admin>
