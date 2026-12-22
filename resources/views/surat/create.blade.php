<x-layouts.admin :title="$mode === 'booking' ? 'Booking Nomor' : 'Buat Nomor Surat'">
    @php($isBooking = $mode === 'booking')
    <x-page-header
        :title="$isBooking ? 'Booking Nomor' : 'Buat Nomor Surat'"
        :description="$isBooking ? 'Nomor langsung dialokasikan dan menunggu data surat dilengkapi.' : 'Terbitkan nomor surat tanpa proses booking.'" />

    <x-card>
        <form method="POST"
              action="{{ $isBooking ? route('surat.booking.store') : route('surat.store') }}"
              enctype="multipart/form-data"
              class="grid gap-5 md:grid-cols-2"
              x-data="{
                  isBooking: {{ $isBooking ? 'true' : 'false' }},
                  date: '{{ old('tgl_surat', today()->toDateString()) }}',
                  modeBooking: '{{ old('mode_booking', 'satuan') }}',
                  penandatanganId: '{{ old('penandatangan_id', '') }}',
                  hariLibur: @js($hariLiburDates ?? []),
                  tugasKadis: @js($tugasKadisList ?? []),
                  penandatanganList: @js($penandatanganList->map(fn($p) => ['id' => (string)$p->id, 'jabatan' => strtolower($p->jabatan)])->values()),
                  items: [{
                      jenis_id: '',
                      klasifikasi_id: '',
                      tgl_surat: '{{ today()->toDateString() }}',
                      penandatangan_id: '',
                      perihal: '',
                      liburError: ''
                  }],
                  liburError: '',

                  validasiTanggal(tgl) {
                      if (!tgl) return '';
                      const parts = tgl.split('-');
                      const d = new Date(parts[0], parts[1] - 1, parts[2]);
                      const day = d.getDay();

                      if (day === 0 || day === 6) {
                          const namaHari = day === 0 ? 'Minggu' : 'Sabtu';
                          return `Tanggal ${parts[2]}/${parts[1]}/${parts[0]} adalah hari ${namaHari} (akhir pekan) dan tidak dapat digunakan.`;
                      }

                      if (this.hariLibur[tgl]) {
                          return `Tanggal ${parts[2]}/${parts[1]}/${parts[0]} adalah hari libur (${this.hariLibur[tgl]}) dan tidak dapat dipilih.`;
                      }

                      return '';
                  },

                  cekTanggal() {
                      this.liburError = this.validasiTanggal(this.date);
                      if (this.liburError) {
                          this.date = '';
                      }
                  },

                  cekTanggalItem(index) {
                      const item = this.items[index];
                      item.liburError = this.validasiTanggal(item.tgl_surat);
                      if (item.liburError) {
                          item.tgl_surat = '';
                      }
                  },

                  cekStKadis(tgl, pejabatId) {
                      if (!tgl || !pejabatId) return null;
                      const pejabat = this.penandatanganList.find(p => p.id === String(pejabatId));
                      if (!pejabat) return null;

                      const isKadis = pejabat.jabatan.includes('kepala dinas') || pejabat.jabatan.includes('kadis');
                      if (!isKadis) return null;

                      return this.tugasKadis.find(st => tgl >= st.mulai && tgl <= st.selesai) || null;
                  },

                  get stKadisAktif() {
                      if (this.isBooking && this.modeBooking === 'paket') return null;
                      return this.cekStKadis(this.date, this.penandatanganId);
                  },

                  get adaBackdate() {
                      const todayStr = '{{ today()->toDateString() }}';
                      if (this.isBooking && this.modeBooking === 'paket') {
                          return this.items.some(i => i.tgl_surat && i.tgl_surat < todayStr);
                      }
                      return this.date && this.date < todayStr;
                  },

                  tambahBaris() {
                      if (this.items.length < 20) {
                          this.items.push({
                              jenis_id: '',
                              klasifikasi_id: '',
                              tgl_surat: '{{ today()->toDateString() }}',
                              penandatangan_id: '',
                              perihal: '',
                              liburError: ''
                          });
                          this.cekTanggalItem(this.items.length - 1);
                      }
                  },

                  hapusBaris(index) {
                      if (this.items.length > 1) {
                          this.items.splice(index, 1);
                      }
                  }
              }"
              x-init="cekTanggal(); cekTanggalItem(0);">
            @csrf

            @if($isBooking)
                {{-- Mode booking: satuan atau paket --}}
                <div class="md:col-span-2">
                    <span class="mb-2 block text-sm font-medium text-slate-700">Jenis pengajuan booking</span>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                               :class="modeBooking === 'satuan' ? 'border-primary-600 bg-primary-50/60 ring-1 ring-primary-600' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="mode_booking" value="satuan" x-model="modeBooking" class="mt-0.5 text-primary-600 focus:ring-primary-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">Booking satuan / berurutan</span>
                                <span class="block text-xs text-slate-500">Booking 1 hingga 10 nomor untuk satu jenis surat yang sama.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                               :class="modeBooking === 'paket' ? 'border-primary-600 bg-primary-50/60 ring-1 ring-primary-600' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="mode_booking" value="paket" x-model="modeBooking" class="mt-0.5 text-primary-600 focus:ring-primary-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-900">Booking per paket (multi-surat)</span>
                                <span class="block text-xs text-slate-500">Kelompokkan beberapa jenis surat berbeda dalam satu paket kegiatan.</span>
                            </span>
                        </label>
                    </div>
                </div>
            @endif

            {{-- Tanggal surat & penandatangan (terbit langsung atau booking satuan) --}}
            <template x-if="!isBooking || modeBooking === 'satuan'">
                <div class="contents">
                    <div>
                        <x-field label="Tanggal surat">
                            <x-input required type="date" name="tgl_surat" x-model="date" @change="cekTanggal()" />
                        </x-field>
                        <p x-show="liburError" x-text="liburError" class="mt-1.5 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700"></p>
                    </div>

                    <x-field label="Penandatangan">
                        <x-select name="penandatangan_id" x-model="penandatanganId">
                            <option value="">Pilih pejabat</option>
                            @foreach($penandatanganList as $pejabat)
                                <option value="{{ $pejabat->id }}" @selected(old('penandatangan_id') == $pejabat->id)>{{ $pejabat->nama }} — {{ $pejabat->jabatan }}</option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>
            </template>

            {{-- Peringatan otomatis jika Kadis sedang dinas luar (ST) --}}
            <div x-show="stKadisAktif" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 md:col-span-2">
                <div class="flex items-start gap-3">
                    <x-icon name="alert-triangle" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                    <div>
                        <p class="font-semibold">Perhatian: Kepala Dinas sedang dinas luar (ST)</p>
                        <p class="mt-1 text-xs leading-relaxed">
                            Pada tanggal tersebut terdaftar Surat Tugas <strong x-text="stKadisAktif?.nomor_st"></strong>
                            (<span x-text="stKadisAktif?.mulai"></span> s.d. <span x-text="stKadisAktif?.selesai"></span>)
                            <span x-show="stKadisAktif?.keperluan"> untuk keperluan: <em x-text="stKadisAktif?.keperluan"></em></span>.
                        </p>
                        <template x-if="stKadisAktif?.pengganti_nama">
                            <p class="mt-2 rounded-lg bg-amber-100/80 px-3 py-1.5 text-xs font-medium text-amber-950">
                                Pelimpahan Nota Dinas (<span x-text="stKadisAktif?.nomor_nd || 'Terlampir'"></span>):
                                penandatangan dialihkan kepada <strong x-text="stKadisAktif?.pengganti_nama"></strong>
                                (<span x-text="stKadisAktif?.pengganti_jabatan"></span>).
                            </p>
                        </template>
                        <template x-if="!stKadisAktif?.pengganti_nama">
                            <p class="mt-1.5 text-xs text-amber-800">Belum ada data pejabat pengganti (Nota Dinas) pada jadwal ST ini.</p>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Alasan tanggal mundur --}}
            <div x-show="adaBackdate" x-cloak class="md:col-span-2">
                <x-field label="Alasan tanggal mundur" hint="Tanggal mundur memerlukan izin khusus dan alasan.">
                    <x-textarea name="alasan_backdate" rows="2">{{ old('alasan_backdate') }}</x-textarea>
                </x-field>
            </div>

            {{-- Bidang & pemohon --}}
            <x-field label="Bidang / unit kerja">
                <x-select required name="bidang_id">
                    <option value="">Pilih bidang</option>
                    @foreach($bidangList as $bidang)
                        <option value="{{ $bidang->id }}" @selected(old('bidang_id') == $bidang->id)>{{ $bidang->nama }}</option>
                    @endforeach
                </x-select>
            </x-field>

            <x-field label="Nama pemohon">
                <x-input required name="nama_pemohon" value="{{ old('nama_pemohon') }}" />
            </x-field>

            {{-- Jenis & klasifikasi (terbit langsung atau booking satuan) --}}
            <template x-if="!isBooking || modeBooking === 'satuan'">
                <div class="contents">
                    <x-field label="Jenis surat">
                        <x-select required name="jenis_id">
                            <option value="">Pilih jenis</option>
                            @foreach($jenisList as $jenis)
                                <option value="{{ $jenis->id }}" @selected(old('jenis_id') == $jenis->id)>{{ $jenis->nama }} ({{ $jenis->kode }})</option>
                            @endforeach
                        </x-select>
                    </x-field>

                    <x-field label="Kode klasifikasi">
                        <x-select required name="klasifikasi_id">
                            <option value="">Pilih klasifikasi</option>
                            @foreach($klasifikasiList as $klasifikasi)
                                <option value="{{ $klasifikasi->id }}" @selected(old('klasifikasi_id') == $klasifikasi->id)>{{ $klasifikasi->kode }} — {{ $klasifikasi->uraian }}</option>
                            @endforeach
                        </x-select>
                    </x-field>
                </div>
            </template>

            @if($isBooking)
                {{-- Booking satuan --}}
                <template x-if="modeBooking === 'satuan'">
                    <div class="contents">
                        <x-field label="Perkiraan perihal" class="md:col-span-2">
                            <x-input required name="perihal" value="{{ old('perihal') }}" />
                        </x-field>
                        <x-field label="Jumlah nomor (1–10)">
                            <x-input required type="number" min="1" max="10" name="jumlah" value="{{ old('jumlah', 1) }}" />
                        </x-field>
                    </div>
                </template>

                {{-- Booking per paket: tanggal & penandatangan per baris --}}
                <template x-if="modeBooking === 'paket'">
                    <div class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 md:col-span-2">
                        <x-field label="Nama paket kegiatan">
                            <x-input required name="nama_paket" value="{{ old('nama_paket') }}" placeholder="Contoh: Paket Pengadaan Perangkat Jaringan" class="bg-white" />
                        </x-field>

                        <div class="flex items-center justify-between gap-3 pt-2">
                            <span class="text-sm font-semibold text-slate-900">Daftar surat dalam paket (<span x-text="items.length"></span> nomor)</span>
                            <x-button size="sm" @click="tambahBaris()"><x-icon name="plus" class="size-3.5" /> Tambah baris surat</x-button>
                        </div>

                        <div class="space-y-3">
                            <template x-for="(item, index) in items" :key="index">
                                <div class="space-y-3 rounded-lg border border-slate-200 bg-white p-4">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                        <span class="text-sm font-semibold text-slate-800">Surat #<span x-text="index + 1"></span></span>
                                        <x-button size="sm" variant="danger-outline" x-show="items.length > 1" @click="hapusBaris(index)">Hapus</x-button>
                                    </div>

                                    <div class="grid gap-3 md:grid-cols-2">
                                        <div>
                                            <x-field label="Tanggal surat">
                                                <x-input required type="date" x-bind:name="`items[${index}][tgl_surat]`" x-model="item.tgl_surat" @change="cekTanggalItem(index)" />
                                            </x-field>
                                            <p x-show="item.liburError" x-text="item.liburError" class="mt-1 rounded border border-red-200 bg-red-50 px-2 py-1 text-xs font-medium text-red-700"></p>
                                        </div>

                                        <x-field label="Penandatangan">
                                            <x-select x-bind:name="`items[${index}][penandatangan_id]`" x-model="item.penandatangan_id">
                                                <option value="">Pilih pejabat</option>
                                                @foreach($penandatanganList as $pejabat)
                                                    <option value="{{ $pejabat->id }}">{{ $pejabat->nama }} — {{ $pejabat->jabatan }}</option>
                                                @endforeach
                                            </x-select>
                                        </x-field>

                                        <x-field label="Jenis surat">
                                            <x-select required x-bind:name="`items[${index}][jenis_id]`" x-model="item.jenis_id">
                                                <option value="">Pilih jenis</option>
                                                @foreach($jenisList as $jenis)
                                                    <option value="{{ $jenis->id }}">{{ $jenis->nama }} ({{ $jenis->kode }})</option>
                                                @endforeach
                                            </x-select>
                                        </x-field>

                                        <x-field label="Klasifikasi">
                                            <x-select required x-bind:name="`items[${index}][klasifikasi_id]`" x-model="item.klasifikasi_id">
                                                <option value="">Pilih klasifikasi</option>
                                                @foreach($klasifikasiList as $klasifikasi)
                                                    <option value="{{ $klasifikasi->id }}">{{ $klasifikasi->kode }} — {{ $klasifikasi->uraian }}</option>
                                                @endforeach
                                            </x-select>
                                        </x-field>

                                        <x-field label="Perkiraan perihal" class="md:col-span-2">
                                            <x-input required x-bind:name="`items[${index}][perihal]`" x-model="item.perihal" placeholder="Perihal surat..." />
                                        </x-field>
                                    </div>

                                    {{-- Info ST Kadis per baris --}}
                                    <template x-if="cekStKadis(item.tgl_surat, item.penandatangan_id)">
                                        <div class="flex items-start gap-2 rounded-lg border border-amber-300 bg-amber-50 p-2.5 text-xs text-amber-900">
                                            <x-icon name="alert-triangle" class="mt-0.5 size-4 shrink-0 text-amber-600" />
                                            <p>
                                                Kadis sedang dinas luar (ST <strong x-text="cekStKadis(item.tgl_surat, item.penandatangan_id)?.nomor_st"></strong>).
                                                <template x-if="cekStKadis(item.tgl_surat, item.penandatangan_id)?.pengganti_nama">
                                                    <span>Dialihkan ke <strong x-text="cekStKadis(item.tgl_surat, item.penandatangan_id)?.pengganti_nama"></strong>.</span>
                                                </template>
                                            </p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            @else
                {{-- Terbit langsung --}}
                <x-field label="Tujuan">
                    <x-input required name="tujuan" value="{{ old('tujuan') }}" />
                </x-field>
                <x-field label="Perihal" class="md:col-span-2">
                    <x-textarea required name="perihal" rows="2">{{ old('perihal') }}</x-textarea>
                </x-field>
                <x-field label="Keterangan">
                    <x-input name="keterangan" value="{{ old('keterangan') }}" />
                </x-field>
                <x-field label="Lampiran PDF (opsional, maks. 5 MB)">
                    <x-input type="file" name="file" accept="application/pdf,.pdf" />
                </x-field>
            @endif

            <div class="flex gap-3 md:col-span-2">
                <x-button type="submit">{{ $isBooking ? 'Booking Nomor' : 'Terbitkan Surat' }}</x-button>
                <x-button :href="route('dashboard')" variant="secondary">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
