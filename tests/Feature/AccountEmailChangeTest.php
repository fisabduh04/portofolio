<?php

use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use App\Notifications\AccountEmailChangeNotice;
use App\Notifications\ConfirmAccountEmailChange;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\View;

uses(Tests\EmailChangeDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Notification::fake();
    Http::preventStrayRequests();
    config(['app.url' => 'https://school.example.test']);
});

/** @return array{User, Pegawai, User} */
function emailWorkflowPeople(): array
{
    $actor = User::factory()->create(['email' => 'manager@example.com', 'password' => 'Manager-password-123!', 'role' => 'admin', 'is_active' => true]);
    $employee = Pegawai::factory()->create(['email' => 'old@example.com', 'nuptk' => '12345']);
    $owner = User::factory()->create(['pegawai_id' => $employee->id, 'role' => 'guru', 'is_active' => true, 'password' => 'Owner-password-123!']);

    return [$actor, $employee, $owner];
}

function requestEmailWorkflow(User $actor, Pegawai $employee, string $email = 'new@example.com'): void
{
    test()->actingAs($actor)->put(route('pegawai.update', $employee), [
        'name' => $employee->name, 'nuptk' => $employee->nuptk, 'email' => $email,
        'current_password' => 'Manager-password-123!',
    ])->assertSessionHasNoErrors()->assertRedirect(route('pegawai.index'));
}

function emailWorkflowUrl(): string
{
    return Notification::sent(new Illuminate\Notifications\AnonymousNotifiable, ConfirmAccountEmailChange::class)->last()->confirmationUrl;
}

it('keeps the old email active until the owner confirms the new email', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    $password = $owner->password;
    Password::createToken($owner);
    requestEmailWorkflow($actor, $employee);
    expect($employee->fresh()->email)->toBe('old@example.com');
    expect($owner->fresh()->email)->toBe('old@example.com');
    Notification::assertSentOnDemand(ConfirmAccountEmailChange::class, fn ($notification, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'new@example.com');
    Notification::assertSentOnDemand(AccountEmailChangeNotice::class, fn ($notification, $channels, $notifiable): bool => ! $notification->confirmed && $notifiable->routes['mail'] === 'old@example.com');
    $url = emailWorkflowUrl();
    $token = basename(parse_url($url, PHP_URL_PATH));
    $change = DB::table('account_email_changes')->sole();
    expect($change->token_hash)->toBe(hash('sha256', $token))->not->toBe($token);
    $this->get($url)->assertOk()->assertSee('Konfirmasi email login baru')->assertHeader('Referrer-Policy', 'no-referrer');
    expect($owner->fresh()->email)->toBe('old@example.com');
    $this->post($url)->assertOk()->assertSee('Email login berhasil diperbarui');
    expect($employee->fresh()->email)->toBe('new@example.com');
    expect($owner->fresh()->email)->toBe('new@example.com');
    expect($owner->fresh()->password)->toBe($password);
    expect($owner->fresh()->email_verified_at)->not->toBeNull();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old@example.com']);
    $this->post($url)->assertNotFound();
});

it('requires the managers password and does not flash it back on failure', function (?string $password) {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    $response = $this->actingAs($actor)->put(route('pegawai.update', $employee), [
        'name' => 'Should not persist', 'nuptk' => $employee->nuptk, 'email' => 'new@example.com', 'current_password' => $password,
    ])->assertSessionHasErrors('current_password');
    expect(session()->getOldInput('current_password'))->toBeNull();
    expect($employee->fresh()->email)->toBe('old@example.com');
    expect($employee->fresh()->name)->toBe($employee->name);
    $this->assertDatabaseCount('account_email_changes', 0);
    Notification::assertNothingSent();
})->with([null, 'incorrect-password']);

it('rejects unknown expired and replaced confirmation tokens without changing either email', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    requestEmailWorkflow($actor, $employee);
    $firstUrl = emailWorkflowUrl();
    $badUrl = preg_replace('/[a-f0-9]{64}$/', str_repeat('0', 64), $firstUrl);
    $this->get($badUrl)->assertNotFound();
    $this->post($badUrl)->assertNotFound();
    requestEmailWorkflow($actor, $employee, 'next@example.com');
    $this->post($firstUrl)->assertNotFound();
    $latestUrl = emailWorkflowUrl();
    DB::table('account_email_changes')->whereNull('cancelled_at')->update(['expires_at' => now()->subMinute()]);
    $this->post($latestUrl)->assertNotFound();
    expect($employee->fresh()->email)->toBe('old@example.com');
    expect($owner->fresh()->email)->toBe('old@example.com');
});

it('rechecks email conflicts and the managers authority at confirmation time', function (string $case) {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    requestEmailWorkflow($actor, $employee);
    $url = emailWorkflowUrl();
    if ($case === 'conflict') {
        User::factory()->create(['email' => 'new@example.com']);
        $this->post($url)->assertSessionHasErrors('email');
    } else {
        $actor->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->post($url)->assertForbidden();
    }
    expect($employee->fresh()->email)->toBe('old@example.com');
    expect($owner->fresh()->email)->toBe('old@example.com');
    expect(DB::table('account_email_changes')->sole()->confirmed_at)->toBeNull();
})->with(['conflict', 'authority']);

it('uses the same verification workflow for imported account email changes', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    $this->actingAs($actor)->post(route('importpegawai'), [
        'file' => UploadedFile::fake()->createWithContent('pegawai.csv', "nuptk,name,email\n12345,Updated Name,new@example.com\n"),
        'current_password' => 'Manager-password-123!',
    ])->assertSessionHasNoErrors();
    expect($employee->fresh()->name)->toBe('Updated Name');
    expect($employee->fresh()->email)->toBe('old@example.com');
    expect($owner->fresh()->email)->toBe('old@example.com');
    $this->post(emailWorkflowUrl())->assertOk();
    expect($owner->fresh()->email)->toBe('new@example.com');
});

it('does not send verification mail before an enclosing transaction commits', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    DB::beginTransaction();
    app(App\Services\AccountEmailChangeService::class)->request($actor, $employee, 'new@example.com', 'Manager-password-123!');
    Notification::assertNothingSent();
    DB::rollBack();
    Notification::assertNothingSent();
    $this->assertDatabaseCount('account_email_changes', 0);
});

it('builds the confirmation URL from application configuration instead of the request host', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    $this->withServerVariables(['HTTP_HOST' => 'untrusted.example']);
    requestEmailWorkflow($actor, $employee);
    expect(emailWorkflowUrl())->toStartWith('https://school.example.test/account-email/confirm/');
});
it('cancels pending email approvals after the requesting managers password is reset', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    requestEmailWorkflow($actor, $employee);
    $url = emailWorkflowUrl();
    app(App\Actions\Fortify\ResetUserPassword::class)->reset($actor, ['password' => 'Changed-manager-456!', 'password_confirmation' => 'Changed-manager-456!']);
    Auth::logout();
    $this->post($url)->assertNotFound();
    expect($owner->fresh()->email)->toBe('old@example.com');
    expect(DB::table('account_email_changes')->sole()->cancelled_at)->not->toBeNull();
});

it('allows an authenticated owner to confirm the email and requires login again afterward', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    requestEmailWorkflow($actor, $employee);
    $url = emailWorkflowUrl();
    Auth::logout();
    $this->post('/login', ['email' => 'old@example.com', 'password' => 'Owner-password-123!'])->assertSessionHasNoErrors();
    $this->get($url)->assertOk()->assertDontSee('type="password"', false);
    $this->post($url)->assertOk();
    $this->assertGuest();
    $this->post('/login', ['email' => 'new@example.com', 'password' => 'Owner-password-123!'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($owner);
});

it('limits repeated wrong manager password confirmations', function () {
    [$actor, $employee, $owner] = emailWorkflowPeople();
    $this->actingAs($actor);
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->put(route('pegawai.update', $employee), [
            'name' => $employee->name, 'nuptk' => $employee->nuptk, 'email' => 'new@example.com', 'current_password' => 'wrong-password',
        ])->assertSessionHasErrors('current_password');
    }
    $this->put(route('pegawai.update', $employee), [
        'name' => $employee->name, 'nuptk' => $employee->nuptk, 'email' => 'new@example.com', 'current_password' => 'Manager-password-123!',
    ])->assertSessionHasErrors('current_password');
    $this->assertDatabaseCount('account_email_changes', 0);
    Notification::assertNothingSent();
});
