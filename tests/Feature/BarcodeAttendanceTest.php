<?php

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\JadwalPiket;
use App\Models\KelasSiswa;
use App\Models\Logbook;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Models\User;
use App\Services\BarcodeSecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(\Carbon\Carbon::parse('2026-10-01 10:00:00'));
    View::share('sekolah', new Sekolah);
});

afterEach(function () {
    $this->travelBack();
});

/** @return array{User, Jadwal, Siswa, array<string, mixed>} */
function barcodeFixture(): array
{
    $year = Tahun::factory()->create(['isActive' => 1]);
    $schedule = Jadwal::factory()->create(['tahun_id' => $year->id, 'hari' => 'Kamis']);
    $schedule->pegawai->update(['email' => fake()->unique()->safeEmail()]);
    $actor = User::factory()->create(['role' => 'guru', 'is_active' => 1, 'pegawai_id' => $schedule->pegawai_id]);
    JadwalPiket::create(['pegawai_id' => $actor->pegawai_id, 'tahun_id' => $year->id, 'hari' => 'Kamis']);
    $student = Siswa::factory()->create();
    KelasSiswa::create(['siswa_id' => $student->id, 'kelas_id' => $schedule->kelas_id, 'tahun_id' => $year->id, 'ket' => 'aktif']);
    $scan = ['local_id' => (string) Str::uuid(), 'barcode' => app(BarcodeSecurityService::class)->generatePayload($student->nipd),
        'actor_id' => $actor->id, 'device_id' => (string) Str::uuid(), 'scanned_at' => now()->toIso8601String(), 'type' => 'masuk'];

    return [$actor, $schedule, $student, $scan];
}

it('authenticates card contents without accepting forged signatures or exposing the key', function () {
    $security = app(BarcodeSecurityService::class);
    $payload = $security->generatePayload('0012345');
    expect($security->verifyPayload($payload))->toBe('0012345')
        ->and($security->verifyPayload(str_replace('0012345', '0012346', $payload)))->toBeNull()
        ->and($security->verifyPayload('0012345|'.str_repeat('0', 32)))->toBeNull()
        ->and($security->verifyPayload($payload.'\n'))->toBeNull()
        ->and($security->verifyPayload('0012345|abcd1234'))->toBeNull();
    config(['app.key' => 'base64:'.base64_encode(str_repeat('b', 32))]);
    expect($security->verifyPayload($payload))->toBeNull();
});

it('records batches once across devices while keeping entry and checkout as separate sessions', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])
        ->assertOk()->assertJsonPath('synced_local_ids', [$scan['local_id']])->assertJsonPath('results.0.method', 'Barcode')->assertJsonPath('results.0.already_recorded', false);
    $retry = [...$scan, 'local_id' => (string) Str::uuid(), 'device_id' => (string) Str::uuid()];
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$retry]])->assertOk()->assertJsonPath('results.0.already_recorded', true);
    $exit = [...$retry, 'local_id' => (string) Str::uuid(), 'type' => 'pulang'];
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$exit]])->assertOk()->assertJsonPath('results.0.already_recorded', false);
    $this->assertDatabaseCount('absensis', 2);
    $this->assertDatabaseCount('logbooks', 2);
    $this->assertDatabaseHas('absensis', ['siswa_id' => $student->id, 'scan_method' => 'barcode', 'scanner_user_id' => $actor->id, 'scanner_device' => $scan['device_id']]);
    expect(Logbook::pluck('kategori')->all())->toBe(['piket_masuk', 'piket_pulang']);
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])->assertOk()->assertJsonPath('results.0.already_recorded', true);
    $this->assertDatabaseCount('absensis', 2);
});

it('preserves existing manual statuses and exposes method details in the authorized recap', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $log = Logbook::create(['jadwal_id' => $schedule->id, 'kelas_id' => $schedule->kelas_id, 'pegawai_id' => $actor->pegawai_id, 'kategori' => 'piket_masuk', 'tanggal' => now()->toDateString()]);
    Absensi::create(['logbook_id' => $log->id, 'siswa_id' => $student->id, 'status' => 'Izin', 'keterangan' => 'Izin orang tua', 'scan_method' => 'manual']);
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])
        ->assertOk()->assertJsonPath('results.0.already_recorded', true)->assertJsonPath('results.0.status', 'Izin')->assertJsonPath('results.0.method', 'Manual');
    $this->assertDatabaseHas('absensis', ['status' => 'Izin', 'keterangan' => 'Izin orang tua', 'scan_method' => 'manual', 'scanner_device' => null]);
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => 1]);
    $this->actingAs($admin)->get(route('absensi.rekap', ['view' => 'detail', 'kategori' => 'piket', 'from' => '2026-10-01', 'to' => '2026-10-01']))
        ->assertOk()->assertSee($student->nama)->assertSee('Manual');
});

it('rejects forged or stale items individually without discarding valid scans', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $bad = [...$scan, 'local_id' => (string) Str::uuid(), 'barcode' => $student->nipd.'|'.str_repeat('0', 32)];
    $old = [...$scan, 'local_id' => (string) Str::uuid(), 'scanned_at' => now()->subDay()->toIso8601String()];
    $future = [...$scan, 'local_id' => (string) Str::uuid(), 'scanned_at' => now()->addMinutes(5)->toIso8601String()];
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan, $bad, $old, $future]])
        ->assertOk()->assertJsonPath('synced_local_ids', [$scan['local_id']])->assertJsonCount(3, 'rejected');
    $this->assertDatabaseCount('absensis', 1);
});

it('does not accept inactive students or ambiguous class placements', function (string $condition) {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    if ($condition === 'inactive') {
        $student->update(['aktif' => 'Tidak Aktif']);
    }
    if ($condition === 'period') {
        Tahun::whereKey($schedule->tahun_id)->update(['isActive' => 0]);
        $actor->update(['role' => 'admin']);
    }
    if ($condition === 'ambiguous') {
        KelasSiswa::create(['siswa_id' => $student->id, 'kelas_id' => \App\Models\Kelas::factory()->create()->id, 'tahun_id' => $schedule->tahun_id, 'ket' => 'aktif']);
    }
    if ($condition === 'schedule') {
        $schedule->update(['hari' => 'Jumat']);
    }
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])
        ->assertOk()->assertJsonPath('synced_local_ids', [])->assertJsonCount(1, 'rejected');
    $this->assertDatabaseCount('absensis', 0);
})->with(['inactive', 'period', 'ambiguous', 'schedule']);

it('limits batches and refuses queue records from another operator', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [[...$scan, 'actor_id' => $actor->id + 1]]])
        ->assertUnprocessable()->assertInvalid(['scans.0.actor_id']);
    $scans = array_map(fn () => [...$scan, 'local_id' => (string) Str::uuid()], range(1, 21));
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => $scans])->assertUnprocessable()->assertInvalid(['scans']);
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => array_slice($scans, 0, 20)])
        ->assertOk()->assertJsonCount(20, 'synced_local_ids');
    $this->assertDatabaseCount('absensis', 1);
});

it('authorizes the scanner and roster for active duty staff only', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $this->getJson(route('barcode-attendance.students'))->assertUnauthorized();
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])->assertUnauthorized();
    $this->actingAs($actor)->get(route('barcode-attendance.index'))->assertOk()->assertSee('data-barcode-scanner', false)->assertSee('Scan Wajah');
    $response = $this->getJson(route('barcode-attendance.students'))->assertOk()->assertJsonPath('students.0.nis', $student->nipd)->assertJsonMissingPath('students.0.barcode')->assertJsonMissingPath('students.0.foto');
    $this->getJson(route('barcode-attendance.students'), ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
    JadwalPiket::query()->delete();
    $this->getJson(route('barcode-attendance.students'))->assertForbidden();
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])->assertForbidden();
});

it('rejects payroll and student accounts even if given a duty assignment', function (string $role) {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $actor->update(['role' => $role]);
    $this->actingAs($actor)->get(route('barcode-attendance.index'))->assertForbidden();
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])->assertForbidden();
})->with(['bendahara', 'siswa', 'staff']);

it('refuses scans after account deactivation and prevents forged metadata fields', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [[...$scan, 'scan_method' => 'face']]])
        ->assertUnprocessable()->assertInvalid(['scans.0']);
    $actor->update(['is_active' => 0]);
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])->assertForbidden();
    $this->assertDatabaseCount('absensis', 0);
});

it('uses one bulk attendance insert for twenty different students', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $scans = [$scan];
    foreach (Siswa::factory()->count(19)->create() as $other) {
        KelasSiswa::create(['siswa_id' => $other->id, 'kelas_id' => $schedule->kelas_id, 'tahun_id' => $schedule->tahun_id, 'ket' => 'aktif']);
        $scans[] = [...$scan, 'local_id' => (string) Str::uuid(), 'barcode' => app(BarcodeSecurityService::class)->generatePayload($other->nipd)];
    }
    DB::enableQueryLog();
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => $scans])->assertOk()->assertJsonCount(20, 'synced_local_ids');
    $inserts = collect(DB::getQueryLog())->filter(fn (array $query) => str_starts_with(strtolower($query['query']), 'insert ignore into `absensis`'));
    DB::disableQueryLog();
    expect($inserts)->toHaveCount(1);
    $this->assertDatabaseCount('absensis', 20);
    $this->assertDatabaseCount('logbooks', 1);
});

it('shares one attendance identity across face barcode and manual writes', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    \App\Models\FaceSample::create(['siswa_id' => $student->id, 'model' => config('face-attendance.model'), 'descriptor' => array_fill(0, 128, 0.1), 'created_by' => $actor->id]);
    $this->actingAs($actor)->postJson(route('face-attendance.store'), ['mode' => 'piket', 'type' => 'masuk', 'descriptor' => array_fill(0, 128, 0.1)])
        ->assertOk()->assertJsonPath('already_recorded', false);
    $this->assertDatabaseHas('absensis', ['scan_method' => 'face', 'siswa_id' => $student->id]);
    $this->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])
        ->assertOk()->assertJsonPath('results.0.already_recorded', true)->assertJsonPath('results.0.method', 'Wajah');
    $this->post(route('absensi.harian.store'), [
        'tanggal' => now()->toDateString(), 'kelas_id' => $schedule->kelas_id, 'kategori' => 'piket_masuk',
        'attendance' => [$student->id => ['status' => 'Izin', 'keterangan' => 'Dikoreksi petugas']],
    ])->assertSessionHas('type', 'success');
    $this->assertDatabaseCount('logbooks', 1);
    $this->assertDatabaseCount('absensis', 1);
    $this->assertDatabaseHas('absensis', ['siswa_id' => $student->id, 'status' => 'Izin', 'scan_method' => 'manual', 'scanner_device' => null]);
});

it('shows scanner device and method in report details without changing attendance totals', function () {
    [$actor, $schedule, $student, $scan] = barcodeFixture();
    $this->actingAs($actor)->postJson(route('barcode-attendance.store-batch'), ['scans' => [$scan]])->assertOk();
    $viewer = User::factory()->create(['role' => 'admin', 'is_active' => 1]);
    $this->actingAs($viewer)->get(route('absensi.rekap', ['view' => 'detail', 'kategori' => 'piket', 'from' => '2026-10-01', 'to' => '2026-10-01']))
        ->assertOk()->assertSee($student->nama)->assertSee('Barcode')->assertSee($scan['device_id']);
    $this->get(route('absensi.rekap-harian', ['date' => '2026-10-01', 'kelas_id' => $schedule->kelas_id, 'type_guru' => 'piket', 'view_mode' => 'detail']))
        ->assertOk()->assertViewHas('summaryStats', fn ($stats) => $stats['Hadir'] === 1);
});
