<?php

use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Http::preventStrayRequests();
});

it('allows the specified management roles to create and edit employee profiles', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
    $employee = Pegawai::factory()->create(['nuptk' => '00112233', 'email' => 'old@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id, 'role' => 'guru']);

    $this->get(route('pegawai.index'))->assertSuccessful();
    $this->get(route('pegawai.create'))->assertSuccessful();
    $this->get(route('pegawai.edit', $employee))->assertSuccessful()->assertSee('employee-documents-tab', false);
    $this->post(route('pegawai.store'), ['name' => 'Pegawai Baru', 'nuptk' => '99887766'])->assertSessionHasNoErrors();
    $this->put(route('pegawai.update', $employee), ['name' => 'Nama Baru', 'nuptk' => '00112233', 'email' => 'new@example.com'])->assertSessionHasNoErrors();

    expect($employee->fresh()->name)->toBe('Nama Baru');
    expect($employee->fresh()->email)->toBe('new@example.com');
    expect($account->fresh()->email)->toBe('new@example.com');
    expect($account->fresh()->role->value)->toBe('guru');
})->with(['admin', 'operator', 'kepala', 'staff']);

it('allows a linked employee to edit their own profile and email but not another employees account', function (string $role) {
    $own = Pegawai::factory()->create(['nuptk' => '00112233', 'email' => 'own@example.com']);
    $other = Pegawai::factory()->create(['name' => 'Tetap', 'nuptk' => '99887766', 'email' => 'other@example.com']);
    $actor = User::factory()->create(['pegawai_id' => $own->id, 'role' => $role, 'is_active' => true]);
    $this->actingAs($actor);

    $this->get(route('pegawai.edit', $own))->assertSuccessful()->assertSee('employee-documents-tab', false);
    $this->put(route('pegawai.update', $own), ['name' => 'Nama Sendiri', 'nuptk' => '00112233', 'email' => 'changed@example.com', 'role' => 'admin'])
        ->assertSessionHasNoErrors()->assertRedirect(route('pegawai.edit', $own));
    $this->get(route('pegawai.index'))->assertForbidden();
    $this->get(route('pegawai.create'))->assertForbidden();
    $this->get(route('pegawai.edit', $other))->assertForbidden();
    $this->get(route('pegawai.show', $other))->assertForbidden();
    $this->put(route('pegawai.update', $other), ['name' => 'Forged', 'nuptk' => '99887766'])->assertForbidden();
    $this->post(route('pegawai.store'), ['name' => 'Forged', 'nuptk' => '77777'])->assertForbidden();
    $this->delete(route('pegawai.destroy', $other))->assertForbidden();
    $this->get(route('exportpegawai'))->assertForbidden();
    $this->post(route('importpegawai'), [])->assertForbidden();

    expect($own->fresh()->name)->toBe('Nama Sendiri');
    expect($actor->fresh()->email)->toBe('changed@example.com');
    expect($actor->fresh()->role->value)->toBe($role);
    expect($other->fresh()->name)->toBe('Tetap');
    expect($other->fresh()->email)->toBe('other@example.com');
    Http::assertNothingSent();
})->with(['guru', 'bendahara']);

it('does not allow an unlinked employee account to choose another profile as its own', function () {
    $this->actingAs(User::factory()->create(['role' => 'guru', 'is_active' => true, 'pegawai_id' => null]));
    $employee = Pegawai::factory()->create();

    $this->get(route('pegawai.edit', $employee))->assertForbidden();
    $this->put(route('pegawai.update', $employee), ['name' => 'Forged', 'nuptk' => '123'])->assertForbidden();
});

it('does not let a lower privileged profile manager replace an administrators login email', function (string $role) {
    $employee = Pegawai::factory()->create(['email' => 'admin@example.com', 'nuptk' => '00112233']);
    $account = User::factory()->create(['pegawai_id' => $employee->id, 'role' => 'admin']);
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));

    $this->put(route('pegawai.update', $employee), ['name' => 'Forged', 'nuptk' => '00112233', 'email' => 'takeover@example.com'])->assertForbidden();

    expect($employee->fresh()->email)->toBe('admin@example.com');
    expect($account->fresh()->email)->toBe('admin@example.com');
})->with(['staff', 'operator']);

it('keeps payroll-only and student accounts out of employee profiles', function (string $role) {
    $employee = Pegawai::factory()->create();
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));

    $this->get(route('pegawai.edit', $employee))->assertForbidden();
    $this->put(route('pegawai.update', $employee), [])->assertForbidden();
})->with(['bendahara', 'siswa']);
