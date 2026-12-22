<x-layouts.admin title="Edit Data Surat">
    <x-page-header title="Edit Data Surat" :description="'Nomor surat tetap: '.$surat->nomor_lengkap" />

    <x-card>
        <form method="POST" action="{{ route('surat.update', $surat) }}" enctype="multipart/form-data" class="grid gap-5 md:grid-cols-2">
            @csrf @method('PUT')

            <x-field label="Nama pemohon">
                <x-input required name="nama_pemohon" value="{{ old('nama_pemohon', $surat->nama_pemohon) }}" />
            </x-field>
            <x-field label="Tanggal surat">
                <x-input type="date" name="tgl_surat" value="{{ old('tgl_surat', $surat->tgl_surat?->toDateString()) }}" />
            </x-field>
            <x-field label="Perihal" class="md:col-span-2">
                <x-textarea required name="perihal" rows="2">{{ old('perihal', $surat->perihal) }}</x-textarea>
            </x-field>
            <x-field label="Tujuan">
                <x-input name="tujuan" value="{{ old('tujuan', $surat->tujuan) }}" />
            </x-field>
            <x-field label="Penandatangan">
                <x-select name="penandatangan_id">
                    <option value="">Pilih pejabat</option>
                    @foreach($penandatanganList as $pejabat)
                        <option value="{{ $pejabat->id }}" @selected(old('penandatangan_id', $surat->penandatangan_id) == $pejabat->id)>{{ $pejabat->nama }} — {{ $pejabat->jabatan }}</option>
                    @endforeach
                </x-select>
            </x-field>
            <x-field label="Keterangan" class="md:col-span-2">
                <x-textarea name="keterangan" rows="2">{{ old('keterangan', $surat->keterangan) }}</x-textarea>
            </x-field>
            <x-field label="Alasan tanggal mundur (jika berlaku)" class="md:col-span-2">
                <x-input name="alasan_backdate" />
            </x-field>
            <x-field label="Lampiran PDF baru (opsional)" class="md:col-span-2">
                <x-input type="file" name="file" accept="application/pdf,.pdf" />
            </x-field>

            <div class="flex gap-2 md:col-span-2">
                <x-button type="submit">Simpan Perubahan</x-button>
                <x-button :href="route('surat.show', $surat)" variant="secondary">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
