<?php

namespace Tests\Feature;

use App\Enums\SuratStatus;
use App\Models\Bidang;
use App\Models\JenisSurat;
use App\Models\Klasifikasi;
use App\Models\LogAktivitas;
use App\Models\Penandatangan;
use App\Models\Surat;
use App\Models\User;
use App\Services\NomorSuratService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\TestCase;

class SuratWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private JenisSurat $jenis;

    private Klasifikasi $klasifikasi;

    private Bidang $bidang;

    private Penandatangan $pejabat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Admin Tes',
            'email' => 'admin@example.test',
            'password' => 'secret',
            'role' => 'super_admin',
            'can_backdate' => true,
        ]);
        $this->jenis = JenisSurat::query()->create([
            'nama' => 'Surat Keluar',
            'kode' => 'SK',
            'format_nomor' => '{klasifikasi}/{urut}/{unit}/{tahun}',
            'aktif' => true,
        ]);
        $this->klasifikasi = Klasifikasi::query()->create(['kode' => '000.1', 'uraian' => 'Umum']);
        $this->bidang = Bidang::query()->create(['nama' => 'Sekretariat', 'kode' => 'SET']);
        $this->pejabat = Penandatangan::query()->create(['nama' => 'Budi', 'jabatan' => 'Kepala', 'nip' => '123']);
    }

    public function test_counter_allocates_sequential_unique_numbers(): void
    {
        $service = app(NomorSuratService::class);
        $first = $service->terbitkan($this->numberData(today()->toDateString()), $this->admin);
        $second = $service->terbitkan($this->numberData(today()->toDateString()), $this->admin);

        $this->assertSame(1, $first->no_urut);
        $this->assertSame(2, $second->no_urut);
        $this->assertNotSame($first->nomor_lengkap, $second->nomor_lengkap);
        $this->assertDatabaseCount('surat', 2);
    }

    public function test_database_rejects_duplicate_formatted_numbers(): void
    {
        $service = app(NomorSuratService::class);
        $first = $service->terbitkan($this->numberData(today()->toDateString()), $this->admin);

        $this->expectException(UniqueConstraintViolationException::class);
        Surat::query()->create([
            ...$this->numberData(today()->toDateString()),
            'no_urut' => 10,
            'tahun' => now()->year,
            'nomor_lengkap' => $first->nomor_lengkap,
            'status' => SuratStatus::Terbit,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_booking_batch_allocates_ten_contiguous_distinct_numbers(): void
    {
        $items = app(NomorSuratService::class)->booking([
            ...$this->numberData(),
            'jumlah' => 10,
        ], $this->admin);

        $this->assertCount(10, $items);
        $this->assertSame(range(1, 10), array_map(fn (Surat $surat): int => $surat->no_urut, $items));
        $this->assertCount(10, array_unique(array_map(fn (Surat $surat): string => $surat->nomor_lengkap, $items)));
    }

    public function test_counter_starts_over_for_a_new_year(): void
    {
        $service = app(NomorSuratService::class);
        $thisYear = (int) now()->year;
        $previousYear = $thisYear - 1;
        $this->assertSame(1, $service->terbitkan($this->numberData("{$previousYear}-12-31"), $this->admin)->no_urut);
        $this->assertSame(1, $service->terbitkan($this->numberData("{$thisYear}-01-01"), $this->admin)->no_urut);
        $this->assertDatabaseCount('counter_nomor', 2);
    }

    public function test_booking_can_be_completed_released_and_expired_without_reusing_numbers(): void
    {
        $service = app(NomorSuratService::class);
        $bookingData = [...$this->numberData(), 'jumlah' => 1];
        $booked = $service->booking($bookingData, $this->admin)[0];
        $this->assertSame(SuratStatus::Dibooking, $booked->status);

        $completed = $service->lengkapi($booked, [
            'perihal' => 'Rapat koordinasi',
            'tujuan' => 'Seluruh unit',
            'tgl_surat' => today()->toDateString(),
            'penandatangan_id' => $this->pejabat->id,
        ], $this->admin);
        $this->assertSame(SuratStatus::Terbit, $completed->status);

        $released = $service->booking($bookingData, $this->admin)[0];
        $service->ubahStatus($released, SuratStatus::TidakTerpakai, 'Permintaan dibatalkan', $this->admin);
        $this->assertSame(SuratStatus::TidakTerpakai, $released->fresh()->status);

        $expired = $service->booking($bookingData, $this->admin)[0];
        $expired->update(['batas_booking' => now()->subMinute()]);
        $this->assertSame(1, $service->expireBookings());
        $this->assertSame(SuratStatus::Kedaluwarsa, $expired->fresh()->status);
        $this->assertSame(3, Surat::query()->count());
        $this->assertDatabaseHas('counter_nomor', ['jenis_id' => $this->jenis->id, 'nomor_terakhir' => 3]);
    }

    public function test_operator_cannot_access_super_admin_master_data(): void
    {
        $operator = User::query()->create([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => 'secret',
            'role' => 'operator',
        ]);

        $response = $this->actingAs($operator)->get(route('master.index', 'jenis-surat'));

        $response->assertForbidden();
    }

    public function test_operator_dashboard_does_not_render_super_admin_navigation(): void
    {
        $operator = User::query()->create([
            'name' => 'Operator',
            'email' => 'operator2@example.test',
            'password' => 'secret',
            'role' => 'operator',
        ]);

        $this->actingAs($operator)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Administrasi')
            ->assertDontSee('Log Aktivitas');
    }

    public function test_booking_and_status_changes_are_written_to_activity_log(): void
    {
        $service = app(NomorSuratService::class);
        $surat = $service->booking([...$this->numberData(), 'jumlah' => 1], $this->admin)[0];
        $service->ubahStatus($surat, SuratStatus::TidakTerpakai, 'Tidak jadi dipakai', $this->admin);

        $this->assertSame(2, LogAktivitas::query()->count());
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'booking_dibuat', 'surat_id' => $surat->id]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'booking_dilepas', 'surat_id' => $surat->id]);
    }

    public function test_authenticated_pages_render_for_their_allowed_roles(): void
    {
        $service = app(NomorSuratService::class);
        $booking = $service->booking([...$this->numberData(), 'jumlah' => 1], $this->admin)[0];

        $this->actingAs($this->admin);
        $this->get(route('surat.index'))->assertOk();
        $this->get(route('surat.bookings'))->assertOk();
        $this->get(route('surat.booking.create'))->assertOk();
        $this->get(route('surat.create'))->assertOk();
        $this->get(route('surat.show', $booking))->assertOk();
        $this->get(route('master.index', 'jenis-surat'))->assertOk();
        $this->get(route('master.settings'))->assertOk();
        $this->get(route('master.users'))->assertOk();
        $this->get(route('master.logs'))->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function numberData(?string $date = null): array
    {
        return [
            'jenis_id' => $this->jenis->id,
            'klasifikasi_id' => $this->klasifikasi->id,
            'bidang_id' => $this->bidang->id,
            'penandatangan_id' => $this->pejabat->id,
            'nama_pemohon' => 'Admin Tes',
            'perihal' => 'Surat pengujian',
            'tujuan' => 'Unit terkait',
            'tgl_surat' => $date,
        ];
    }
}
