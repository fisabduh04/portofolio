<?php

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
});

it('allows only active operator admin and kepala to generate and print cards', function (string $role, bool $allowed) {
    $actor = User::factory()->create(['role' => $role, 'is_active' => 1]);
    $year = Tahun::factory()->create(['isActive' => 1]);
    $class = Kelas::factory()->create();
    $student = Siswa::factory()->create();
    KelasSiswa::create(['siswa_id' => $student->id, 'kelas_id' => $class->id, 'tahun_id' => $year->id, 'ket' => 'aktif']);
    $this->actingAs($actor);
    $filters = ['tahun_id' => $year->id, 'kelas_id' => $class->id];
    $index = $this->get(route('barcode-cards.index', $filters));
    $print = $this->get(route('barcode-cards.print', [...$filters, 'siswa_ids' => [$student->id]]));
    if ($allowed) {
        $index->assertOk()->assertSee($student->nama)->assertSee('Cetak Kartu');
        $print->assertOk()->assertSee('data:image/svg+xml;base64,', false)->assertSee($student->nipd);
    } else {
        $index->assertForbidden();
        $print->assertForbidden();
    }
})->with([['operator', true], ['admin', true], ['kepala', true], ['guru', false], ['siswa', false], ['staff', false], ['bendahara', false]]);

it('refuses print selections outside the chosen class or inactive students', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $year = Tahun::factory()->create(['isActive' => 1]);
    $class = Kelas::factory()->create();
    $student = Siswa::factory()->create();
    $this->actingAs($actor)->getJson(route('barcode-cards.print', ['tahun_id' => $year->id, 'kelas_id' => $class->id, 'siswa_ids' => [$student->id]]))
        ->assertUnprocessable()->assertInvalid(['siswa_ids']);
    KelasSiswa::create(['siswa_id' => $student->id, 'kelas_id' => $class->id, 'tahun_id' => $year->id, 'ket' => 'aktif']);
    $student->update(['aktif' => 'Tidak Aktif']);
    $this->getJson(route('barcode-cards.print', ['tahun_id' => $year->id, 'kelas_id' => $class->id, 'siswa_ids' => [$student->id]]))
        ->assertUnprocessable()->assertInvalid(['siswa_ids']);
});

it('prints a batch without leaking unescaped student names', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $year = Tahun::factory()->create(['isActive' => 1]);
    $class = Kelas::factory()->create();
    $students = Siswa::factory()->count(2)->create();
    foreach ($students as $student) {
        KelasSiswa::create(['siswa_id' => $student->id, 'kelas_id' => $class->id, 'tahun_id' => $year->id]);
    }
    $students->first()->update(['nama' => '<script>alert(1)</script>']);
    $this->actingAs($actor)->get(route('barcode-cards.print', ['tahun_id' => $year->id, 'kelas_id' => $class->id, 'siswa_ids' => $students->modelKeys()]))
        ->assertOk()->assertSee('alert(1)')->assertDontSee('<script>alert(1)</script>', false)
        ->assertViewHas('cards', fn ($cards) => $cards->count() === 2);
});

it('blocks inactive accounts and unauthenticated card requests', function () {
    $this->get(route('barcode-cards.index'))->assertRedirect(route('login'));
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => 0]);
    $this->actingAs($actor)->get(route('barcode-cards.index'))->assertRedirect(route('login'));
});

it('lists every active period and defaults to the latest active period only', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $first = Tahun::factory()->create(['isActive' => 1]);
    $second = Tahun::factory()->create(['isActive' => 1]);
    Tahun::factory()->create(['isActive' => 0]);

    $this->actingAs($actor)->get(route('barcode-cards.index'))->assertOk()
        ->assertViewHas('years', fn ($years) => $years->modelKeys() === [$second->id, $first->id])
        ->assertViewHas('yearId', $second->id);
    $this->get(route('barcode-cards.index', ['tahun_id' => $first->id]))->assertOk()->assertViewHas('yearId', $first->id);
});

it('refuses inactive periods in listing and printing including a previously opened form', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $year = Tahun::factory()->create(['isActive' => 1]);
    $class = Kelas::factory()->create();
    $student = Siswa::factory()->create();
    KelasSiswa::create(['siswa_id' => $student->id, 'kelas_id' => $class->id, 'tahun_id' => $year->id, 'ket' => 'aktif']);
    $filters = ['tahun_id' => $year->id, 'kelas_id' => $class->id];
    $this->actingAs($actor)->get(route('barcode-cards.index', $filters))->assertOk()->assertSee($student->nama);
    $year->update(['isActive' => 0]);

    $this->getJson(route('barcode-cards.index', $filters))->assertUnprocessable()->assertInvalid(['tahun_id' => 'Pilih tahun ajaran/semester yang aktif.']);
    $this->getJson(route('barcode-cards.print', [...$filters, 'siswa_ids' => [$student->id]]))->assertUnprocessable()->assertInvalid(['tahun_id' => 'Pilih tahun ajaran/semester yang aktif.']);
    $this->assertDatabaseHas('kelas_siswas', ['siswa_id' => $student->id, 'tahun_id' => $year->id]);
});

it('shows an empty state when no period is active without falling back to historical data', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    Tahun::factory()->create(['isActive' => 0]);

    $this->actingAs($actor)->get(route('barcode-cards.index'))->assertOk()
        ->assertViewHas('years', fn ($years) => $years->isEmpty())
        ->assertViewHas('yearId', null)->assertViewHas('students', null)
        ->assertSee('Tidak ada periode aktif');
});
