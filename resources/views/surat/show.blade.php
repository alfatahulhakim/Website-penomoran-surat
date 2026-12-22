<x-layouts.admin :title="$surat->nomor_lengkap">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('surat.index') }}" class="text-sm font-medium text-primary-700 hover:underline">&larr; Kembali ke register</a>
            <h1 class="mt-3 break-all text-2xl font-semibold tracking-tight text-slate-900">{{ $surat->nomor_lengkap }}</h1>
            <p class="mt-1 text-sm text-slate-500">Detail nomor surat</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-badge-status :status="$surat->status" />
                @if($surat->paketBooking)
                    <span class="rounded-md bg-primary-50 px-2.5 py-1 text-xs font-medium text-primary-700 ring-1 ring-inset ring-primary-600/20">
                        Paket: {{ $surat->paketBooking->kode_paket }} — {{ $surat->paketBooking->nama_paket }}
                    </span>
                @endif
                @if($surat->tugasKadis)
                    <span class="rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">
                        ST Kadis: {{ $surat->tugasKadis->nomor_st }}
                    </span>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $surat)
                <x-button variant="secondary" :href="route('surat.edit', $surat)">Edit Data</x-button>
            @endcan
            @if($surat->file_path)
                <x-button variant="secondary" :href="route('surat.file.download', $surat)"><x-icon name="download" /> Unduh PDF</x-button>
            @endif
            @if(auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('surat.destroy', $surat) }}" onsubmit="return confirm('Hapus data ini? Nomor tidak akan digunakan kembali.')">
                    @csrf @method('DELETE')
                    <x-button type="submit" variant="danger">Hapus</x-button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card title="Informasi Surat">
                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    @php
                        $penandatanganText = $surat->penandatangan?->nama ?? '—';
                        if ($surat->penandatangan_pengganti_nama) {
                            $penandatanganText .= ' (Dilimpahkan ke: ' . $surat->penandatangan_pengganti_nama . ' - ' . $surat->penandatangan_pengganti_jabatan . ')';
                        }
                    @endphp
                    @foreach([
                        'Jenis Surat' => $surat->jenis->nama,
                        'Klasifikasi' => $surat->klasifikasi->kode.' — '.$surat->klasifikasi->uraian,
                        'Bidang' => $surat->bidang->nama,
                        'Pemohon' => $surat->nama_pemohon,
                        'Perihal' => $surat->perihal ?? 'Belum dilengkapi',
                        'Tujuan' => $surat->tujuan ?? '—',
                        'Tanggal Surat' => $surat->tgl_surat?->format('d F Y') ?? '—',
                        'Penandatangan' => $penandatanganText,
                        'Booking' => $surat->tgl_booking?->format('d/m/Y H:i') ?? '—',
                        'Batas Booking' => $surat->batas_booking?->format('d/m/Y H:i') ?? '—',
                        'Keterangan' => $surat->keterangan ?? '—'
                    ] as $label => $value)
                        <div>
                            <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                    @if($surat->alasan_backdate)<div class="sm:col-span-2"><dt class="text-xs font-medium text-slate-500">Alasan tanggal mundur</dt><dd class="mt-1 text-sm">{{ $surat->alasan_backdate }}</dd></div>@endif
                    @if($surat->alasan_batal)<div class="sm:col-span-2"><dt class="text-xs font-medium text-slate-500">Alasan pembatalan</dt><dd class="mt-1 text-sm text-red-700">{{ $surat->alasan_batal }}</dd></div>@endif
                </dl>
            </x-card>

            {{-- INFORMASI DINAS LUAR KADIS & NOTA DINAS --}}
            @if($surat->tugasKadis)
                <x-card title="Informasi Dinas Luar (ST) & Nota Dinas Pelimpahan">
                    <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-950 space-y-2">
                        <p><strong>Nomor ST Kadis:</strong> {{ $surat->tugasKadis->nomor_st }} ({{ $surat->tugasKadis->tanggal_mulai->format('d/m/Y') }} s.d. {{ $surat->tugasKadis->tanggal_selesai->format('d/m/Y') }})</p>
                        @if($surat->tugasKadis->keperluan_st)
                            <p><strong>Keperluan:</strong> {{ $surat->tugasKadis->keperluan_st }}</p>
                        @endif
                        @if($surat->tugasKadis->nomor_nd || $surat->penandatangan_pengganti_nama)
                            <div class="border-t border-amber-200 pt-2 mt-2">
                                <p><strong>Nomor Nota Dinas:</strong> {{ $surat->tugasKadis->nomor_nd ?? '—' }}</p>
                                <p><strong>Pejabat Pengganti (Plh/Plt):</strong> {{ $surat->penandatangan_pengganti_nama ?? $surat->tugasKadis->pejabat_pengganti_nama ?? '—' }} ({{ $surat->penandatangan_pengganti_jabatan ?? $surat->tugasKadis->pejabat_pengganti_jabatan ?? '' }})</p>
                            </div>
                        @endif
                    </div>
                </x-card>
            @endif

            {{-- DAFTAR NOMOR DALAM SATU PAKET BOOKING --}}
            @if($surat->paketBooking)
                <x-card title="Kelompok Paket Booking: {{ $surat->paketBooking->kode_paket }} ({{ $surat->paketBooking->nama_paket }})">
                    <div class="divide-y divide-slate-100 text-sm">
                        @foreach($surat->paketBooking->surat()->with('jenis')->get() as $anggota)
                            <div class="flex items-center justify-between py-2.5">
                                <div>
                                    <a href="{{ route('surat.show', $anggota) }}" class="font-medium {{ $anggota->id === $surat->id ? 'text-slate-900 underline' : 'text-primary-700 hover:underline' }}">
                                        {{ $anggota->nomor_lengkap }}
                                    </a>
                                    <span class="block text-xs text-slate-500">{{ $anggota->jenis->nama }} &bull; {{ $anggota->perihal }}</span>
                                </div>
                                <x-badge-status :status="$anggota->status" />
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif

            @if($surat->file_path)
                <x-card title="Pratinjau PDF">
                    <iframe src="{{ route('surat.file.preview', $surat) }}" title="Pratinjau PDF surat" class="h-[32rem] w-full rounded-lg border"></iframe>
                    <form class="mt-3" method="POST" action="{{ route('surat.file.delete', $surat) }}" onsubmit="return confirm('Hapus lampiran PDF?')">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger-outline" size="sm">Hapus File PDF</x-button>
                    </form>
                </x-card>
            @endif

            @if($surat->status === \App\Enums\SuratStatus::Dibooking)
                <x-card title="Lengkapi Data Booking">
                    @php
                        $hariLiburMap = \App\Models\HariLibur::query()->pluck('keterangan', 'tanggal')->toArray();
                        $defaultTgl = old('tgl_surat', $surat->tgl_surat?->toDateString() ?? today()->toDateString());
                    @endphp
                    <form method="POST"
                          action="{{ route('surat.complete', $surat) }}"
                          enctype="multipart/form-data"
                          class="grid gap-4 sm:grid-cols-2"
                          x-data="{
                              date: '{{ $defaultTgl }}',
                              hariLibur: @js($hariLiburMap),
                              liburError: '',
                              cekTanggal() {
                                  this.liburError = '';
                                  if (!this.date) return;
                                  const parts = this.date.split('-');
                                  const d = new Date(parts[0], parts[1] - 1, parts[2]);
                                  const day = d.getDay();
                                  if (day === 0 || day === 6) {
                                      this.liburError = `Tanggal ${parts[2]}/${parts[1]}/${parts[0]} adalah akhir pekan dan tidak dapat dipilih.`;
                                      this.date = '';
                                      return;
                                  }
                                  if (this.hariLibur[this.date]) {
                                      this.liburError = `Tanggal ${parts[2]}/${parts[1]}/${parts[0]} adalah hari libur (${this.hariLibur[this.date]}).`;
                                      this.date = '';
                                  }
                              }
                          }">
                        @csrf
                        <x-field label="Perihal">
                            <x-input required name="perihal" value="{{ old('perihal', $surat->perihal) }}" />
                        </x-field>
                        <x-field label="Tujuan">
                            <x-input required name="tujuan" value="{{ old('tujuan') }}" />
                        </x-field>
                        <div>
                            <x-field label="Tanggal surat">
                                <x-input required type="date" name="tgl_surat" x-model="date" @change="cekTanggal()" />
                            </x-field>
                            <p x-show="liburError" x-text="liburError" class="mt-1.5 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700"></p>
                        </div>
                        <x-field label="Penandatangan">
                            <x-select required name="penandatangan_id">
                                <option value="">Pilih pejabat</option>
                                @foreach(\App\Models\Penandatangan::query()->orderBy('nama')->get() as $pejabat)
                                    <option value="{{ $pejabat->id }}" @selected(old('penandatangan_id', $surat->penandatangan_id) == $pejabat->id)>{{ $pejabat->nama }} — {{ $pejabat->jabatan }}</option>
                                @endforeach
                            </x-select>
                        </x-field>
                        <x-field label="Alasan tanggal mundur (jika diperlukan)" class="sm:col-span-2">
                            <x-textarea name="alasan_backdate" rows="2">{{ old('alasan_backdate', $surat->alasan_backdate) }}</x-textarea>
                        </x-field>
                        <x-field label="Lampiran PDF (opsional)" class="sm:col-span-2">
                            <x-input type="file" name="file" accept="application/pdf,.pdf" />
                        </x-field>
                        <div class="sm:col-span-2"><x-button type="submit">Lengkapi dan Terbitkan</x-button></div>
                    </form>
                </x-card>
            @endif

            @if($surat->status === \App\Enums\SuratStatus::Terbit)
                <x-card title="Pembatalan Nomor">
                    <form method="POST" action="{{ route('surat.cancel', $surat) }}" class="flex flex-col gap-3 sm:flex-row">
                        @csrf
                        <x-input required name="alasan" placeholder="Alasan wajib pembatalan" class="min-w-0 flex-1" />
                        <x-button type="submit" variant="danger">Batalkan Nomor</x-button>
                    </form>
                </x-card>
            @endif
        </div>

        <x-card title="Riwayat Status" class="self-start">
            <ol class="relative space-y-5 border-l border-slate-200 pl-5">
                @foreach($surat->riwayat as $history)
                    <li class="relative">
                        <span class="absolute -left-[1.6rem] top-1.5 size-2.5 rounded-full border-2 border-white bg-primary-500 ring-1 ring-primary-200"></span>
                        <p class="text-sm font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($history->status_sesudah)) }}</p>
                        <p class="text-xs text-slate-500">{{ $history->created_at->format('d/m/Y H:i') }} oleh {{ $history->user?->name ?? 'Sistem' }}</p>
                        @if($history->catatan)
                            <p class="mt-1 text-xs text-slate-600">{{ $history->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </x-card>
    </div>
</x-layouts.admin>