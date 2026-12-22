<x-layouts.admin title="Pengaturan">
    <x-page-header title="Pengaturan Sistem" description="Atur identitas instansi dan masa aktif booking nomor." />

    <x-card>
        <form method="POST" action="{{ route('master.settings.save') }}" class="max-w-2xl space-y-5">
            @csrf @method('PUT')
            <x-field label="Kode unit" hint="Digunakan sebagai bagian nomor surat, contoh DISKOMINSA.">
                <x-input required name="kode_unit" value="{{ $settings['kode_unit'] }}" />
            </x-field>
            <x-field label="Batas booking (hari kerja)">
                <x-input required type="number" min="1" max="30" name="batas_booking_hari" value="{{ $settings['batas_booking_hari'] }}" />
            </x-field>
            <x-field label="Nama instansi">
                <x-input required name="nama_instansi" value="{{ $settings['nama_instansi'] }}" />
            </x-field>
            <x-button type="submit">Simpan pengaturan</x-button>
        </form>
    </x-card>
</x-layouts.admin>
