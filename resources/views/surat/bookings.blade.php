<x-layouts.admin title="Daftar Booking">
    <x-page-header title="Daftar Booking" description="Pantau masa booking dan lengkapi data sebelum tenggat.">
        <x-button :href="route('surat.booking.create')"><x-icon name="plus-circle" /> Booking Nomor</x-button>
    </x-page-header>

    <x-table>
        <thead>
            <tr>
                <th>Nomor</th>
                <th>Pemohon / perihal</th>
                <th>Unit</th>
                <th>Tenggat</th>
                <th class="min-w-[15rem]">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($surat as $item)
                @php($urgent = $item->batas_booking?->lessThanOrEqualTo(now()->addDay()))
                <tr @class(['!bg-red-50/60' => $urgent]) >
                    <td class="whitespace-nowrap align-top">
                        <a href="{{ route('surat.show', $item) }}" class="font-semibold text-primary-700 hover:underline">{{ $item->nomor_lengkap }}</a>
                        <div class="text-xs text-slate-500">{{ $item->jenis->nama }}</div>
                        @if($item->paketBooking)
                            <span class="mt-1 inline-block rounded-md bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">
                                Paket: {{ $item->paketBooking->kode_paket }} ({{ $item->paketBooking->nama_paket }})
                            </span>
                        @endif
                    </td>
                    <td class="align-top">
                        <div class="font-medium text-slate-800">{{ $item->nama_pemohon }}</div>
                        <div class="text-xs text-slate-500">{{ $item->perihal }}</div>
                        @if($item->tugasKadis)
                            <span class="mt-1 inline-block rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                ST Kadis: {{ $item->tugasKadis->nomor_st }}
                                @if($item->penandatangan_pengganti_nama)
                                    &bull; Plh/Pengganti: {{ $item->penandatangan_pengganti_nama }}
                                @endif
                            </span>
                        @endif
                    </td>
                    <td class="align-top">{{ $item->bidang->nama }}</td>
                    <td class="whitespace-nowrap align-top">
                        <div @class(['font-semibold text-red-600' => $urgent, 'text-slate-800' => ! $urgent])>{{ $item->batas_booking?->format('d/m/Y H:i') }}</div>
                        <div class="text-xs text-slate-500">Booking {{ $item->tgl_booking?->format('d/m/Y') }}</div>
                    </td>
                    <td class="align-top">
                        <x-button size="sm" :href="route('surat.show', $item)" class="mb-2">Lengkapi</x-button>
                        <form method="POST" action="{{ route('surat.release', $item) }}" class="flex gap-2">
                            @csrf
                            <x-input name="alasan" required placeholder="Alasan melepas" />
                            <x-button type="submit" size="sm" variant="danger-outline">Lepas</x-button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center text-slate-500">Tidak ada booking aktif.</td>
                </tr>
            @endforelse
        </tbody>
    </x-table>

    <div class="mt-4">{{ $surat->links() }}</div>
</x-layouts.admin>
