<x-layouts.admin title="Pengguna">
    <x-page-header title="Pengguna Sistem" description="Kelola akses dan peran administrator internal." />

    <x-card title="Tambah pengguna" class="mb-6">
        <form method="POST" action="{{ route('master.users.store') }}" class="grid gap-4 md:grid-cols-3">
            @csrf
            <x-field label="Nama"><x-input required name="name" /></x-field>
            <x-field label="Email"><x-input required type="email" name="email" /></x-field>
            <x-field label="Peran">
                <x-select name="role">
                    <option value="operator">Admin Operator</option>
                    <option value="super_admin">Super Admin</option>
                </x-select>
            </x-field>
            <x-field label="Kata sandi"><x-input required type="password" name="password" /></x-field>
            <x-field label="Konfirmasi kata sandi"><x-input required type="password" name="password_confirmation" /></x-field>
            <label class="flex items-center gap-2 text-sm text-slate-700 md:pt-7">
                <input type="checkbox" name="can_backdate" value="1" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"> Izin tanggal mundur
            </label>
            <div class="md:col-span-3"><x-button type="submit">Buat pengguna</x-button></div>
        </form>
    </x-card>

    <x-table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Peran</th>
                <th>Tanggal dibuat</th>
                <th><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
                <tr>
                    <td class="font-medium text-slate-900">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->isSuperAdmin() ? 'Super Admin' : 'Admin Operator' }}{{ $user->can_backdate ? ', izin backdate' : '' }}</td>
                    <td>{{ $user->created_at->format('d/m/Y') }}</td>
                    <td class="text-right">
                        @if(! $user->is(auth()->user()))
                            <form method="POST" action="{{ route('master.users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>

    <div class="mt-5">{{ $users->links() }}</div>
</x-layouts.admin>
