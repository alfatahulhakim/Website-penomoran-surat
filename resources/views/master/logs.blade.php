<x-layouts.admin title="Log Aktivitas">
    <x-page-header title="Log Aktivitas" description="Jejak perubahan dan akses sistem secara kronologis." />

    <x-card class="mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-field label="Jenis aksi"><x-input name="aksi" value="{{ request('aksi') }}" placeholder="Jenis aksi" /></x-field>
            <x-field label="Dari"><x-input type="date" name="dari" value="{{ request('dari') }}" /></x-field>
            <x-field label="Sampai"><x-input type="date" name="sampai" value="{{ request('sampai') }}" /></x-field>
            <x-button type="submit">Terapkan filter</x-button>
        </form>
    </x-card>

    <x-table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Detail</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ $log->waktu?->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                    <td class="font-medium text-slate-900">{{ $log->aksi }}</td>
                    <td class="max-w-lg truncate text-xs text-slate-500">{{ json_encode($log->detail, JSON_UNESCAPED_UNICODE) }}</td>
                    <td class="text-xs">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-slate-500">Tidak ada log.</td></tr>
            @endforelse
        </tbody>
    </x-table>

    <div class="mt-5">{{ $logs->links() }}</div>
</x-layouts.admin>
