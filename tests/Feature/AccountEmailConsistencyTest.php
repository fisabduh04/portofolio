<?php

use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Http::preventStrayRequests();
});

it('creates an account from the employee email and ignores a submitted second email', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $employee = Pegawai::factory()->create(['email' => 'employee@example.com']);
    $this->actingAs($admin)->post(route('operator.users.store'), [
        'pegawai_id' => $employee->id, 'role' => 'guru', 'email' => 'forged@example.com',
    ])->assertSessionHasNoErrors();
    $account = $employee->fresh()->user;
    expect($account->getRawOriginal('email'))->toBe('employee@example.com');
    expect($account->email)->toBe($employee->email);
    expect((bool) $account->is_active)->toBeFalse();
});

it('changes both emails through the employee form without changing credentials or access', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $employee = Pegawai::factory()->create(['email' => 'old@example.com', 'nuptk' => '12345']);
    $account = User::factory()->create(['pegawai_id' => $employee->id, 'role' => 'guru', 'is_active' => true]);
    $password = $account->password;
    Password::createToken($account);
    $this->actingAs($admin)->put(route('pegawai.update', $employee), [
        'name' => $employee->name, 'nuptk' => $employee->nuptk, 'email' => ' New@Example.com ',
    ])->assertSessionHasNoErrors();
    expect($employee->fresh()->email)->toBe('new@example.com');
    expect($account->fresh()->getRawOriginal('email'))->toBe('new@example.com');
    expect($account->fresh()->password)->toBe($password);
    expect($account->fresh()->role->value)->toBe('guru');
    expect((bool) $account->fresh()->is_active)->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old@example.com']);
});

it('rolls back the employee email when account synchronization fails', function () {
    $employee = Pegawai::factory()->create(['email' => 'before@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    $connection = DB::connection();
    $connection->beforeExecuting(function (string $query): void {
        if (str_starts_with(strtolower($query), 'update `users` set `email`')) {
            throw new RuntimeException('Simulated account update failure');
        }
    });
    try {
        $employee->update(['email' => 'after@example.com']);
        $this->fail('Email update should fail.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated account update failure');
    }
    expect($employee->fresh()->email)->toBe('before@example.com');
    expect($account->fresh()->getRawOriginal('email'))->toBe('before@example.com');
});

it('refuses a conflicting email without changing either record', function () {
    User::factory()->create(['email' => 'occupied@example.com']);
    $employee = Pegawai::factory()->create(['email' => 'original@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    try {
        $employee->update(['email' => 'occupied@example.com']);
        $this->fail('Conflicting email should be rejected.');
    } catch (ValidationException) {
        expect($employee->fresh()->email)->toBe('original@example.com');
        expect($account->fresh()->getRawOriginal('email'))->toBe('original@example.com');
    }
});

it('preserves an existing administrator when the seeder runs again', function () {
    $employee = Pegawai::factory()->create(['email' => 'admin@local.test']);
    $account = User::factory()->create(['pegawai_id' => $employee->id, 'role' => 'kepala', 'is_active' => false, 'password' => 'Original-strong-password']);
    $password = $account->password;
    $this->seed(UserSeeder::class);
    expect($account->fresh()->getRawOriginal('email'))->toBe('admin@local.test');
    expect($account->fresh()->password)->toBe($password);
    expect($account->fresh()->role->value)->toBe('kepala');
    expect((bool) $account->fresh()->is_active)->toBeFalse();
});

it('preserves administrator login with the same email in both tables', function () {
    $employee = Pegawai::factory()->create(['email' => 'admin@local.test']);
    $account = User::factory()->create(['pegawai_id' => $employee->id, 'password' => 'password123', 'role' => 'admin', 'is_active' => true]);
    $this->post('/login', ['email' => 'admin@local.test', 'password' => 'password123'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($account);
    expect($account->getRawOriginal('email'))->toBe($employee->email);
});

it('prevents writing a different account email directly', function () {
    $employee = Pegawai::factory()->create(['email' => 'employee@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    expect(fn () => $account->update(['email' => 'another@example.com']))->toThrow(ValidationException::class);
    expect($account->fresh()->getRawOriginal('email'))->toBe($employee->fresh()->email);
});

it('does not include the retired bulk email synchronization in deployable migrations', function () {
    $migrations = app('migrator')->getMigrationFiles(database_path('migrations'));

    expect($migrations)->not->toHaveKey('2026_11_30_101043_synchronize_linked_user_emails');
});

it('synchronizes legacy stored emails without changing password role or status', function () {
    $employee = Pegawai::factory()->create(['email' => 'employee@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id, 'is_active' => false]);
    $password = $account->password;
    DB::table('users')->where('id', $account->id)->update(['email' => 'legacy@example.com']);
    $migration = require database_path('migrations/2026_11_30_101043_synchronize_linked_user_emails.php');
    $migration->up();
    expect($account->fresh()->getRawOriginal('email'))->toBe('employee@example.com');
    expect($account->fresh()->password)->toBe($password);
    expect((bool) $account->fresh()->is_active)->toBeFalse();
})->skip('Migrasi sinkronisasi massal email dibatalkan atas permintaan pengguna.');

it('rejects conflicting legacy data before changing any email', function () {
    $employee = Pegawai::factory()->create(['email' => 'old@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    User::factory()->create(['email' => 'occupied@example.com']);
    DB::table('pegawais')->where('id', $employee->id)->update(['email' => 'occupied@example.com']);
    $migration = require database_path('migrations/2026_11_30_101043_synchronize_linked_user_emails.php');
    expect(fn () => $migration->up())->toThrow(LogicException::class);
    expect($account->fresh()->getRawOriginal('email'))->toBe('old@example.com');
})->skip('Migrasi sinkronisasi massal email dibatalkan atas permintaan pengguna.');
it('repairs swapped legacy emails without a temporary uniqueness conflict', function () {
    $first = Pegawai::factory()->create(['email' => 'first@example.com']);
    $second = Pegawai::factory()->create(['email' => 'second@example.com']);
    $firstAccount = User::factory()->create(['pegawai_id' => $first->id]);
    $secondAccount = User::factory()->create(['pegawai_id' => $second->id]);
    DB::table('users')->whereIn('id', [$firstAccount->id, $secondAccount->id])->update(['email' => null]);
    DB::table('users')->where('id', $firstAccount->id)->update(['email' => 'second@example.com']);
    DB::table('users')->where('id', $secondAccount->id)->update(['email' => 'first@example.com']);
    $migration = require database_path('migrations/2026_11_30_101043_synchronize_linked_user_emails.php');
    $migration->up();
    expect($firstAccount->fresh()->email)->toBe($first->email);
    expect($secondAccount->fresh()->email)->toBe($second->email);
})->skip('Migrasi sinkronisasi massal email dibatalkan atas permintaan pengguna.');

it('normalizes legacy employee and account emails together', function () {
    $employee = Pegawai::factory()->create(['email' => 'original@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    DB::table('pegawais')->where('id', $employee->id)->update(['email' => ' New@Example.com ']);
    $migration = require database_path('migrations/2026_11_30_101043_synchronize_linked_user_emails.php');
    $migration->up();
    expect($employee->fresh()->email)->toBe('new@example.com');
    expect($account->fresh()->email)->toBe('new@example.com');
})->skip('Migrasi sinkronisasi massal email dibatalkan atas permintaan pengguna.');

it('refuses the example account seeder outside local and testing environments', function () {
    app()->detectEnvironment(fn () => 'production');
    expect(fn () => $this->seed(UserSeeder::class))->toThrow(LogicException::class);
    $this->assertDatabaseCount('users', 0);
});
