<?php

use App\Models\User;
use App\Services\GoogleDriveClient;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(Tests\TestCase::class);

beforeEach(function () {
    config(['services.google_drive' => [
        'account_email' => 'school@example.com',
        'client_id' => 'test-client', 'client_secret' => 'test-secret',
        'redirect_uri' => 'https://example.test/integrations/google-drive/callback',
    ]]);
    Http::preventStrayRequests();
});

function oauthAdministrator(): User
{
    $actor = new User(['role' => 'admin', 'is_active' => true]);
    $actor->id = 77;

    return $actor;
}

/** @return array<string, mixed> */
function oauthPending(): array
{
    return ['state' => str_repeat('s', 64), 'verifier' => str_repeat('v', 96), 'actor_id' => 77, 'expires_at' => now()->addMinutes(10)->timestamp];
}

function oauthGoogleFake(array $tokenChanges = [], string $account = 'account123', string $email = 'school@example.com'): void
{
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'test-access', 'refresh_token' => 'test-refresh',
            'expires_in' => 3600, 'scope' => GoogleDriveClient::SCOPE, ...$tokenChanges,
        ]),
        'https://www.googleapis.com/drive/v3/about*' => Http::response(['user' => ['permissionId' => $account, 'emailAddress' => $email]]),
        'https://www.googleapis.com/drive/v3/files' => Http::response(['id' => 'folder123']),
        'https://www.googleapis.com/drive/v3/files/folder123*' => Http::response([
            'id' => 'folder123', 'shared' => false, 'trashed' => false,
            'mimeType' => 'application/vnd.google-apps.folder', 'owners' => [['permissionId' => $account]],
        ]),
    ]);
}

it('starts Google authorization with narrow scope expiring state and PKCE without leaking secrets', function () {
    Storage::fake('document_credentials');
    $response = $this->actingAs(oauthAdministrator())->post(route('google-drive.connect'))->assertRedirect();
    $url = $response->headers->get('Location');
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    $pending = session('google_drive_oauth');
    expect(parse_url($url, PHP_URL_HOST))->toBe('accounts.google.com');
    expect($query['scope'])->toBe(GoogleDriveClient::SCOPE)
        ->and($query['access_type'])->toBe('offline')
        ->and($query['redirect_uri'])->toBe('https://example.test/integrations/google-drive/callback')
        ->and($query['state'])->toBe($pending['state'])
        ->and($query['code_challenge'])->toBe(rtrim(strtr(base64_encode(hash('sha256', $pending['verifier'], true)), '+/', '-_'), '='))
        ->and($query['code_challenge_method'])->toBe('S256');
    expect($url)->not->toContain('test-secret')->not->toContain($pending['verifier']);
    Http::assertNothingSent();
    Storage::disk('document_credentials')->assertMissing('google-drive.enc');
});

it('exchanges a valid one-time callback and encrypts long-term credentials outside public storage', function () {
    Storage::fake('document_credentials');
    oauthGoogleFake();
    $this->actingAs(oauthAdministrator())->withSession(['google_drive_oauth' => oauthPending()])
        ->get(route('google-drive.callback', ['state' => str_repeat('s', 64), 'code' => 'test-code']))
        ->assertRedirect(route('dokumen.index'))->assertSessionHas('success')->assertSessionMissing('google_drive_oauth');
    $encrypted = Storage::disk('document_credentials')->get('google-drive.enc');
    expect($encrypted)->not->toContain('test-refresh')->not->toContain('test-access');
    $connection = json_decode(Crypt::decryptString($encrypted), true);
    expect($connection['refresh_token'])->toBe('test-refresh')
        ->and($connection['account_id'])->toBe('account123')->and($connection['folder_id'])->toBe('folder123');
    Storage::disk('document_credentials')->assertExists('google-drive.enc');
    Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['code'] === 'test-code' && $request['code_verifier'] === str_repeat('v', 96)
        && $request['redirect_uri'] === 'https://example.test/integrations/google-drive/callback');
    $this->get(route('google-drive.callback', ['state' => str_repeat('s', 64), 'code' => 'test-code']))->assertStatus(419);
    expect(Storage::disk('document_credentials')->allFiles())->toHaveCount(1);
});

it('rejects missing expired mismatched or cross-account state before contacting Google', function (string $case) {
    $pending = oauthPending();
    if ($case === 'expired') {
        $pending['expires_at'] = now()->subMinute()->timestamp;
    }
    if ($case === 'actor') {
        $pending['actor_id'] = 88;
    }
    $state = $case === 'mismatch' ? 'wrong-state' : str_repeat('s', 64);
    $this->actingAs(oauthAdministrator())->withSession($case === 'missing' ? [] : ['google_drive_oauth' => $pending])
        ->get(route('google-drive.callback', ['state' => $state, 'code' => 'test-code']))->assertStatus(419);
    Http::assertNothingSent();
})->with(['missing', 'expired', 'mismatch', 'actor']);

it('handles refusal of consent without storing or requesting tokens', function () {
    $this->actingAs(oauthAdministrator())->withSession(['google_drive_oauth' => oauthPending()])
        ->get(route('google-drive.callback', ['state' => str_repeat('s', 64), 'error' => 'access_denied']))
        ->assertRedirect(route('dokumen.index'))->assertSessionHas('error')->assertSessionMissing('google_drive_oauth');
    Http::assertNothingSent();
});

it('refuses incomplete grants without creating a saved connection', function (string $case) {
    Storage::fake('document_credentials');
    oauthGoogleFake($case === 'scope' ? ['scope' => 'https://www.googleapis.com/auth/drive.readonly'] : ['refresh_token' => null]);
    $this->actingAs(oauthAdministrator())->withSession(['google_drive_oauth' => oauthPending()])
        ->get(route('google-drive.callback', ['state' => str_repeat('s', 64), 'code' => 'test-code']))
        ->assertSessionHas('error');
    Storage::disk('document_credentials')->assertMissing('google-drive.enc');
    Http::assertNotSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/drive/v3/'));
})->with(['scope', 'refresh']);

it('preserves an existing connection when a different Google account is authorized', function () {
    Storage::fake('document_credentials');
    $old = Crypt::encryptString(json_encode(['account_id' => 'original-account', 'folder_id' => 'original-folder', 'refresh_token' => 'original-refresh']));
    Storage::disk('document_credentials')->put('google-drive.enc', $old);
    oauthGoogleFake(account: 'different-account');
    $this->actingAs(oauthAdministrator())->withSession(['google_drive_oauth' => oauthPending()])
        ->get(route('google-drive.callback', ['state' => str_repeat('s', 64), 'code' => 'test-code']))
        ->assertSessionHas('error');
    expect(Storage::disk('document_credentials')->get('google-drive.enc'))->toBe($old);
    Http::assertNotSent(fn (ClientRequest $request): bool => $request->url() === 'https://www.googleapis.com/drive/v3/files');
    Storage::disk('document_credentials')->assertExists('google-drive.enc');
});

it('refreshes expired access while retaining the refresh token', function () {
    Storage::fake('document_credentials');
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'test-client'), 'account_id' => 'account123', 'folder_id' => 'folder123',
        'account_email' => 'school@example.com',
        'refresh_token' => 'test-refresh', 'access_token' => 'old-access', 'expires_at' => now()->subMinute()->timestamp,
    ])));
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'new-access', 'expires_in' => 3600]),
        'https://www.googleapis.com/drive/v3/files/generateIds*' => Http::response(['ids' => ['new_file_id']]),
    ]);
    expect(app(GoogleDriveClient::class)->generateId())->toBe('new_file_id');
    Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['grant_type'] === 'refresh_token' && $request['refresh_token'] === 'test-refresh');
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/generateIds')
        && $request->hasHeader('Authorization', 'Bearer new-access'));
    $saved = json_decode(Crypt::decryptString(Storage::disk('document_credentials')->get('google-drive.enc')), true);
    expect($saved['refresh_token'])->toBe('test-refresh')->and($saved['access_token'])->toBe('new-access');
    Storage::disk('document_credentials')->assertExists('google-drive.enc');
});

it('does not start authorization with missing credentials or an insecure public callback', function (string $case) {
    Storage::fake('document_credentials');
    if ($case === 'missing') {
        config(['services.google_drive.client_secret' => null]);
    } else {
        config(['services.google_drive.redirect_uri' => 'http://example.test/callback']);
    }
    $this->actingAs(oauthAdministrator())->post(route('google-drive.connect'))
        ->assertRedirect(route('dokumen.index'))->assertSessionHas('error')->assertSessionMissing('google_drive_oauth');
    Http::assertNothingSent();
})->with(['missing', 'insecure']);

it('protects the connect action from cross-site form submissions', function () {
    $this->app->instance('env', 'production');
    $this->actingAs(oauthAdministrator())->withHeaders(['Sec-Fetch-Site' => 'cross-site'])
        ->post(route('google-drive.connect'))->assertStatus(419);
    Http::assertNothingSent();
});

it('refuses an otherwise valid grant for an email outside the configured school account', function () {
    Storage::fake('document_credentials');
    oauthGoogleFake(email: 'personal@example.com');
    $this->actingAs(oauthAdministrator())->withSession(['google_drive_oauth' => oauthPending()])
        ->get(route('google-drive.callback', ['state' => str_repeat('s', 64), 'code' => 'test-code']))
        ->assertSessionHas('error');
    Storage::disk('document_credentials')->assertMissing('google-drive.enc');
    Http::assertNotSent(fn (ClientRequest $request): bool => $request->url() === 'https://www.googleapis.com/drive/v3/files');
});

it('requires reauthorization if the configured school email changes', function () {
    Storage::fake('document_credentials');
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'test-client'), 'account_email' => 'previous@example.com',
        'refresh_token' => 'test-refresh', 'account_id' => 'account123', 'folder_id' => 'folder123',
    ])));
    expect(app(GoogleDriveClient::class)->connected())->toBeFalse();
    Http::assertNothingSent();
    Storage::disk('document_credentials')->assertExists('google-drive.enc');
});
