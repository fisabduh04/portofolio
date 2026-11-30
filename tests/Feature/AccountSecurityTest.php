<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

uses(Tests\AccountDatabaseTestCase::class);

it('rejects an established authenticated session after a password reset', function () {
    Route::middleware(['web', 'auth'])->get('/_account-security-probe', fn () => response()->json(['ok' => true]));
    $account = User::factory()->create(['password' => 'Old-password-123!', 'is_active' => true]);
    $this->post('/login', ['email' => $account->email, 'password' => 'Old-password-123!'])->assertSessionHasNoErrors();
    $this->get('/_account-security-probe')->assertOk();
    app(ResetUserPassword::class)->reset($account, ['password' => 'New-password-456!', 'password_confirmation' => 'New-password-456!']);
    Auth::forgetGuards();
    $this->get('/_account-security-probe')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('deletes database sessions for only the account whose password was reset', function () {
    $account = User::factory()->create(['password' => 'Old-password-123!', 'remember_token' => 'old-token']);
    $other = User::factory()->create();
    foreach (['first' => $account->id, 'second' => $account->id, 'other' => $other->id] as $id => $userId) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
    }
    config(['session.driver' => 'database']);
    app(ResetUserPassword::class)->reset($account, ['password' => 'New-password-456!', 'password_confirmation' => 'New-password-456!']);
    $this->assertDatabaseMissing('sessions', ['user_id' => $account->id]);
    $this->assertDatabaseHas('sessions', ['id' => 'other', 'user_id' => $other->id]);
    expect($account->fresh()->remember_token)->not->toBe('old-token');
    expect(Hash::check('New-password-456!', $account->fresh()->password))->toBeTrue();
});

it('rolls back a password reset when database session revocation fails', function () {
    $account = User::factory()->create(['password' => 'Old-password-123!', 'remember_token' => 'old-token']);
    $password = $account->password;
    config(['session.driver' => 'database', 'session.table' => 'missing_session_table_for_test']);
    expect(fn () => app(ResetUserPassword::class)->reset($account, [
        'password' => 'New-password-456!', 'password_confirmation' => 'New-password-456!',
    ]))->toThrow(QueryException::class);
    expect($account->fresh()->password)->toBe($password);
    expect($account->fresh()->remember_token)->toBe('old-token');
});

it('rejects a stale employee email update without overwriting the latest email', function () {
    $employee = Pegawai::factory()->create(['email' => 'original@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    $stale = Pegawai::findOrFail($employee->id);
    $employee->update(['email' => 'latest@example.com']);
    expect(fn () => $stale->update(['email' => 'stale@example.com']))->toThrow(ValidationException::class);
    expect($employee->fresh()->email)->toBe('latest@example.com');
    expect($account->fresh()->email)->toBe('latest@example.com');
});

it('uses the latest employee email when creating an account from an older selection', function () {
    $employee = Pegawai::factory()->create(['email' => 'original@example.com']);
    $oldSelection = Pegawai::findOrFail($employee->id);
    $employee->update(['email' => 'latest@example.com']);
    $account = User::factory()->create(['pegawai_id' => $oldSelection->id, 'email' => $oldSelection->email]);
    expect($account->fresh()->email)->toBe('latest@example.com');
});

it('rejects a second account for the same employee at the application and database boundaries', function () {
    $employee = Pegawai::factory()->create(['email' => 'owner@example.com']);
    $account = User::factory()->create(['pegawai_id' => $employee->id]);
    expect(fn () => User::factory()->create(['pegawai_id' => $employee->id]))->toThrow(ValidationException::class);
    expect(fn () => DB::table('users')->insert([
        'pegawai_id' => $employee->id, 'name' => 'Second account', 'email' => 'other@example.com',
        'password' => Hash::make('Password-123!'), 'role' => 'guru', 'is_active' => true,
    ]))->toThrow(QueryException::class);
    $this->assertDatabaseCount('users', 1);
    expect($account->fresh()->email)->toBe($employee->email);
});
it('returns the same recovery response for active inactive and unknown email addresses', function () {
    Illuminate\Support\Facades\Notification::fake();
    $active = User::factory()->create(['email' => 'active@example.com', 'is_active' => true]);
    User::factory()->create(['email' => 'inactive@example.com', 'is_active' => false]);
    $responses = [];
    foreach (['active@example.com', 'inactive@example.com', 'unknown@example.com'] as $email) {
        $responses[] = $this->postJson(route('password.email'), ['email' => $email])->assertOk()->json();
    }
    expect($responses[0])->toBe($responses[1])->toBe($responses[2]);
    Illuminate\Support\Facades\Notification::assertSentTo($active, Illuminate\Auth\Notifications\ResetPassword::class);
    Illuminate\Support\Facades\Notification::assertCount(1);
    $this->assertDatabaseCount('password_reset_tokens', 1);
});

it('limits recovery requests per IP even when email addresses are different', function () {
    Illuminate\Support\Facades\Notification::fake();
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->postJson(route('password.email'), ['email' => 'unknown-'.$attempt.'@example.com'])->assertOk();
    }
    $this->postJson(route('password.email'), ['email' => 'another@example.com'])->assertTooManyRequests();
    Illuminate\Support\Facades\Notification::assertNothingSent();
});

it('keeps recovery delivery failures private while logging only the exception type', function () {
    Illuminate\Support\Facades\Log::spy();
    $broker = Mockery::mock(Illuminate\Contracts\Auth\PasswordBroker::class);
    $broker->shouldReceive('sendResetLink')->once()->andThrow(new RuntimeException('private-transport-detail'));
    Illuminate\Support\Facades\Password::shouldReceive('broker')->once()->andReturn($broker);
    $this->postJson(route('password.email'), ['email' => 'user@example.com'])->assertOk()
        ->assertJsonPath('message', 'Jika akun memenuhi syarat, petunjuk pemulihan akan dikirim ke email tersebut.')
        ->assertDontSee('private-transport-detail');
    Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->with(
        'Pengiriman petunjuk pemulihan akun gagal', ['exception_type' => RuntimeException::class],
    );
});

it('serializes account creation against another connection using the same employee', function () {
    $employee = Pegawai::factory()->create(['email' => 'concurrent@example.com']);
    DB::commit();
    DB::beginTransaction();
    config(['database.connections.account_competitor' => array_replace(DB::connection()->getConfig(), ['name' => 'account_competitor'])]);
    $competitor = DB::connection('account_competitor');
    $competitor->statement('SET SESSION innodb_lock_wait_timeout = 1');
    $attempted = false;
    $blocked = false;
    User::creating(function (User $user) use ($employee, &$attempted, &$blocked): void {
        if ($attempted || $user->getConnectionName() === 'account_competitor') {
            return;
        }
        $attempted = true;
        try {
            $other = new User(['pegawai_id' => $employee->id, 'email' => $employee->email, 'name' => 'Concurrent account', 'password' => 'Password-123!', 'role' => 'guru', 'is_active' => true]);
            $other->setConnection('account_competitor')->save();
        } catch (QueryException $exception) {
            $blocked = (int) ($exception->errorInfo[1] ?? 0) === 1205;
        }
    });
    try {
        User::factory()->create(['pegawai_id' => $employee->id]);
        expect($attempted)->toBeTrue();
        expect($blocked)->toBeTrue();
        $this->assertDatabaseCount('users', 1);
    } finally {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        DB::table('users')->where('pegawai_id', $employee->id)->delete();
        DB::table('pegawais')->where('id', $employee->id)->delete();
        DB::disconnect('account_competitor');
        DB::beginTransaction();
    }
});
