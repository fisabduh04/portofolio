<?php

use App\Models\Sekolah;
use App\Models\User;
use App\Services\GoogleDriveClient;
use App\Services\GoogleDriveSettings;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

uses(Tests\TestCase::class);

beforeEach(function () {
    config(['services.google_drive' => [
        'account_email' => 'school@example.com', 'client_id' => 'test-client',
        'client_secret' => 'private-test-secret', 'redirect_uri' => 'https://school.test/integrations/google-drive/callback',
    ]]);
});

function prepareDriveSettings(): User
{
    Storage::fake('document_credentials');
    Http::preventStrayRequests();
    View::share('sekolah', new Sekolah(['nama_sekolah' => 'Sekolah Pengujian']));
    $actor = new User(['name' => 'Admin', 'role' => 'admin', 'is_active' => true]);
    $actor->id = 91;

    return $actor;
}

/** @return array<string, mixed> */
function savedSettingsConnection(bool $expired = false): array
{
    $connection = [
        'client_hash' => hash('sha256', 'test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'account123', 'folder_id' => 'folder123',
        'access_token' => 'private-test-access', 'refresh_token' => 'private-test-refresh',
        'expires_at' => ($expired ? now()->subMinute() : now()->addHour())->timestamp,
    ];
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode($connection)));

    return $connection;
}

function fakeSettingsDrive(array $userChanges = [], array $folderChanges = []): void
{
    Http::fake([
        'https://www.googleapis.com/drive/v3/about*' => Http::response(['user' => [
            'permissionId' => 'account123', 'emailAddress' => 'school@example.com', ...$userChanges,
        ]]),
        'https://www.googleapis.com/drive/v3/files/folder123*' => Http::response([
            'id' => 'folder123', 'shared' => false, 'trashed' => false,
            'mimeType' => 'application/vnd.google-apps.folder',
            'owners' => [['permissionId' => 'account123']], ...$folderChanges,
        ]),
    ]);
}

it('shows environment settings without displaying secrets or claiming an unchecked connection works', function () {
    $admin = prepareDriveSettings();
    savedSettingsConnection();

    $response = $this->actingAs($admin)->get(route('settings.google-drive.edit'));

    $response->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Izin tersimpan')->assertSee('belum diperiksa')
        ->assertSee('school@example.com')->assertSee('test-client')
        ->assertSee('https://school.test/integrations/google-drive/callback', false)
        ->assertDontSee('private-test-secret')->assertDontSee('private-test-access')->assertDontSee('private-test-refresh');

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//h1'))->toHaveCount(1);
    expect(trim($xpath->query('//h1')->item(0)->textContent))->toBe('Google Drive');
    expect($xpath->query('//details[summary[normalize-space(.)="Panduan pemasangan"] and not(@open)]'))->toHaveCount(1);
    $response->assertSeeInOrder(['<span>Periksa koneksi</span>', '<span>Hubungkan ulang</span>'], false);
    Http::assertNothingSent();
});

it('shows initial setup and derives the callback from the installation URL when credentials are absent', function () {
    $admin = prepareDriveSettings();
    config(['services.google_drive' => [], 'app.url' => 'https://second-school.test']);

    $this->actingAs($admin)->get(route('settings.google-drive.edit'))->assertSee('Belum disiapkan')
        ->assertSee('https://second-school.test/integrations/google-drive/callback', false)
        ->assertDontSee('name="from_settings"', false);

    Http::assertNothingSent();
});

it('updates the secret on the same bound client without replacing archive identity or tokens', function () {
    $admin = prepareDriveSettings();
    savedSettingsConnection();
    $original = Storage::disk('document_credentials')->get('google-drive.enc');
    app(GoogleDriveSettings::class)->rememberCheck([
        'status' => 'ok', 'message' => 'Previous result', 'checked_at' => now()->toIso8601String(),
    ]);

    $this->actingAs($admin)->put(route('settings.google-drive.update'), [
        'account_email' => 'school@example.com', 'client_id' => 'test-client', 'client_secret' => 'rotated-secret',
    ])->assertSessionHas('success');

    expect(Storage::disk('document_credentials')->get('google-drive.enc'))->toBe($original);
    expect(app(GoogleDriveSettings::class)->values()['client_secret'])->toBe('rotated-secret');
    expect(app(GoogleDriveSettings::class)->lastCheck())->toBeNull();
    Http::assertNothingSent();
});

it('stores encrypted school settings and uses them without changing environment configuration', function () {
    $admin = prepareDriveSettings();

    $this->actingAs($admin)->put(route('settings.google-drive.update'), [
        'account_email' => 'SCHOOL-B@example.com', 'client_id' => 'school-b-client', 'client_secret' => 'school-b-secret',
    ])->assertRedirect(route('settings.google-drive.edit'))->assertSessionHas('success');

    $stored = Storage::disk('document_credentials')->get('google-drive-settings.enc');
    expect($stored)->not->toContain('school-b-secret')->not->toContain('school-b@example.com');
    expect(json_decode(Crypt::decryptString($stored), true))->toBe([
        'account_email' => 'school-b@example.com', 'client_id' => 'school-b-client', 'client_secret' => 'school-b-secret',
    ]);
    expect(config('services.google_drive.client_id'))->toBe('test-client');
    $url = app(GoogleDriveClient::class)->authorizationUrl('state', 'verifier');
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    expect($query['client_id'])->toBe('school-b-client')->and($query['login_hint'])->toBe('school-b@example.com');
    expect($url)->not->toContain('school-b-secret');
    Http::assertNothingSent();
});

it('retains the existing secret when its field is left blank', function () {
    $admin = prepareDriveSettings();

    $this->actingAs($admin)->put(route('settings.google-drive.update'), [
        'account_email' => 'school@example.com', 'client_id' => 'test-client', 'client_secret' => '',
    ])->assertSessionHas('success');

    expect(app(GoogleDriveSettings::class)->summary()['has_secret'])->toBeTrue();
    expect(app(GoogleDriveSettings::class)->values()['client_secret'])->toBe('private-test-secret');
    Http::assertNothingSent();
});

it('requires a new secret when a new client is configured before any connection exists', function () {
    $admin = prepareDriveSettings();

    $this->actingAs($admin)->from(route('settings.google-drive.edit'))->put(route('settings.google-drive.update'), [
        'account_email' => 'school@example.com', 'client_id' => 'new-client',
    ])->assertSessionHasErrors('client_secret');

    Storage::disk('document_credentials')->assertMissing('google-drive-settings.enc');
    Http::assertNothingSent();
});

it('preserves the bound account and client when an administrator attempts to switch archive identity', function (string $field) {
    $admin = prepareDriveSettings();
    savedSettingsConnection();
    $original = Storage::disk('document_credentials')->get('google-drive.enc');
    $input = ['account_email' => 'school@example.com', 'client_id' => 'test-client', 'client_secret' => 'new-secret'];
    $input[$field] = $field === 'account_email' ? 'other@example.com' : 'different-client';

    $this->actingAs($admin)->from(route('settings.google-drive.edit'))
        ->put(route('settings.google-drive.update'), $input)->assertSessionHasErrors('account_email');

    expect(Storage::disk('document_credentials')->get('google-drive.enc'))->toBe($original);
    Storage::disk('document_credentials')->assertMissing('google-drive-settings.enc');
    Http::assertNothingSent();
})->with(['account_email', 'client_id']);

it('does not flash a submitted secret when validation fails', function () {
    $admin = prepareDriveSettings();

    $this->actingAs($admin)->from(route('settings.google-drive.edit'))->put(route('settings.google-drive.update'), [
        'account_email' => 'not-an-email', 'client_id' => 'test-client', 'client_secret' => 'do-not-flash-this-secret',
    ])->assertSessionHasErrors('account_email')->assertSessionMissing('_old_input.client_secret');

    $this->get(route('settings.google-drive.edit'))->assertDontSee('do-not-flash-this-secret');
    Storage::disk('document_credentials')->assertMissing('google-drive-settings.enc');
    Http::assertNothingSent();
});

it('rejects callback and token fields submitted through the settings form', function () {
    $admin = prepareDriveSettings();

    $this->actingAs($admin)->put(route('settings.google-drive.update'), [
        'account_email' => 'school@example.com', 'client_id' => 'test-client',
        'redirect_uri' => 'https://attacker.test', 'refresh_token' => 'forged-token', 'folder_id' => 'forged-folder',
    ])->assertSessionHasErrors(['redirect_uri', 'refresh_token', 'folder_id']);

    Storage::disk('document_credentials')->assertMissing('google-drive-settings.enc');
    Http::assertNothingSent();
});

it('denies every non-admin role at all settings endpoints', function () {
    prepareDriveSettings();
    foreach (['kepala', 'operator', 'guru', 'staff', 'bendahara', 'siswa'] as $index => $role) {
        $actor = new User(['role' => $role, 'is_active' => true]);
        $actor->id = 92 + $index;
        $this->actingAs($actor)->get(route('settings.google-drive.edit'))->assertForbidden();
        $this->put(route('settings.google-drive.update'), [])->assertForbidden();
        $this->post(route('settings.google-drive.check'))->assertForbidden();
    }

    Storage::disk('document_credentials')->assertMissing('google-drive-settings.enc');
    Http::assertNothingSent();
});

it('redirects guests and inactive administrators before accessing private settings', function () {
    $admin = prepareDriveSettings();
    $this->get(route('settings.google-drive.edit'))->assertRedirect(route('login'));
    $this->put(route('settings.google-drive.update'), [])->assertRedirect(route('login'));
    $this->post(route('settings.google-drive.check'))->assertRedirect(route('login'));
    $admin->is_active = false;

    $this->actingAs($admin)->get(route('settings.google-drive.edit'))->assertRedirect(route('login'));

    Http::assertNothingSent();
});

it('checks the saved account and private root using only read requests', function () {
    $admin = prepareDriveSettings();
    savedSettingsConnection();
    $original = Storage::disk('document_credentials')->get('google-drive.enc');
    fakeSettingsDrive();

    $this->actingAs($admin)->post(route('settings.google-drive.check'))->assertSessionHas('success');

    expect(app(GoogleDriveSettings::class)->lastCheck()['status'])->toBe('ok');
    expect(Storage::disk('document_credentials')->get('google-drive.enc'))->toBe($original);
    $this->get(route('settings.google-drive.edit'))->assertSee('Pemeriksaan terakhir berhasil');
    Http::assertSentCount(2);
    Http::assertNotSent(fn (ClientRequest $request): bool => $request->method() !== 'GET');
});

it('explains rejected refresh tokens without exposing the Google response', function (string $error, string $reason) {
    $admin = prepareDriveSettings();
    savedSettingsConnection(expired: true);
    $original = Storage::disk('document_credentials')->get('google-drive.enc');
    Http::fake(['https://oauth2.googleapis.com/token' => Http::response([
        'error' => $error, 'error_description' => 'private-provider-description',
    ], 400)]);

    $this->actingAs($admin)->post(route('settings.google-drive.check'))->assertSessionHas('error');

    expect(app(GoogleDriveSettings::class)->lastCheck()['status'])->toBe($reason);
    expect(Storage::disk('document_credentials')->get('google-drive.enc'))->toBe($original);
    $this->get(route('settings.google-drive.edit'))->assertDontSee('private-provider-description')
        ->assertDontSee('private-test-secret')->assertDontSee('private-test-refresh');
    Http::assertSentCount(1);
})->with([['invalid_grant', 'reauthorize'], ['invalid_client', 'credentials']]);

it('refuses a mismatched account or a shared or trashed archive root', function (string $case, string $reason) {
    $admin = prepareDriveSettings();
    savedSettingsConnection();
    fakeSettingsDrive(
        userChanges: $case === 'account' ? ['permissionId' => 'different-account'] : [],
        folderChanges: match ($case) {
            'shared' => ['shared' => true], 'trashed' => ['trashed' => true], default => []
        },
    );

    $this->actingAs($admin)->post(route('settings.google-drive.check'))->assertSessionHas('error');

    expect(app(GoogleDriveSettings::class)->lastCheck()['status'])->toBe($reason);
    Http::assertNotSent(fn (ClientRequest $request): bool => $request->method() !== 'GET');
})->with([['account', 'account'], ['shared', 'access'], ['trashed', 'access']]);

it('reports network failures without changing the saved connection', function () {
    $admin = prepareDriveSettings();
    savedSettingsConnection();
    Http::fake(['*' => Http::failedConnection()]);

    $this->actingAs($admin)->post(route('settings.google-drive.check'))->assertSessionHas('error');

    expect(app(GoogleDriveSettings::class)->lastCheck()['status'])->toBe('network');
    Http::assertSentCount(1);
});

it('fails closed when the settings file cannot be read', function () {
    $admin = prepareDriveSettings();
    Storage::disk('document_credentials')->put('google-drive-settings.enc', 'corrupted-private-settings');

    $this->actingAs($admin)->get(route('settings.google-drive.edit'))
        ->assertSee('Pengaturan privat belum dapat dibaca')->assertDontSee('name="client_secret"', false);

    expect(Storage::disk('document_credentials')->get('google-drive-settings.enc'))->toBe('corrupted-private-settings');
    Http::assertNothingSent();
});

it('protects settings changes with csrf verification', function () {
    $admin = prepareDriveSettings();
    $this->app->instance('env', 'production');

    $this->actingAs($admin)->withHeaders(['Sec-Fetch-Site' => 'cross-site'])->put(route('settings.google-drive.update'), [
        'account_email' => 'school@example.com', 'client_id' => 'test-client',
    ])->assertStatus(419);

    Storage::disk('document_credentials')->assertMissing('google-drive-settings.enc');
    Http::assertNothingSent();
});

it('groups existing school and account links under settings without duplicating them in master data', function () {
    $admin = prepareDriveSettings();

    $response = $this->actingAs($admin)->get(route('settings.google-drive.edit'));

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    expect($xpath->query('//ul[@id="dropdown-pengaturan"]//a')->length)->toBe(3);
    foreach (['sekolah.index', 'operator.users.index'] as $route) {
        $url = route($route);
        expect($xpath->query('//ul[@id="dropdown-pengaturan"]//a[@href="'.$url.'"]')->length)->toBe(1);
        expect($xpath->query('//ul[@id="dropdown-akademik"]//a[@href="'.$url.'"]')->length)->toBe(0);
    }
    expect($xpath->query('//button[@aria-controls="dropdown-pengaturan"][@aria-expanded="true"]')->length)->toBe(1);
});

it('returns to settings after authorization started from settings', function () {
    $admin = prepareDriveSettings();
    $this->actingAs($admin)->post(route('google-drive.connect'), ['from_settings' => 1])->assertRedirect();
    $pending = session('google_drive_oauth');

    $this->get(route('google-drive.callback', ['state' => $pending['state'], 'error' => 'access_denied']))
        ->assertRedirect(route('settings.google-drive.edit'))->assertSessionHas('error');

    Http::assertNothingSent();
});

it('exchanges authorization using the school settings and returns to the settings page', function () {
    $admin = prepareDriveSettings();
    app(GoogleDriveSettings::class)->save([
        'account_email' => 'second-school@example.com', 'client_id' => 'second-client', 'client_secret' => 'second-secret',
    ]);
    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response([
            'access_token' => 'second-access', 'refresh_token' => 'second-refresh',
            'expires_in' => 3600, 'scope' => GoogleDriveClient::SCOPE,
        ]),
        'https://www.googleapis.com/drive/v3/about*' => Http::response(['user' => [
            'permissionId' => 'second-account', 'emailAddress' => 'second-school@example.com',
        ]]),
        'https://www.googleapis.com/drive/v3/files' => Http::response(['id' => 'second-folder']),
        'https://www.googleapis.com/drive/v3/files/second-folder*' => Http::response([
            'id' => 'second-folder', 'shared' => false, 'trashed' => false,
            'mimeType' => 'application/vnd.google-apps.folder', 'owners' => [['permissionId' => 'second-account']],
        ]),
    ]);
    $this->actingAs($admin)->post(route('google-drive.connect'), ['from_settings' => 1]);
    $pending = session('google_drive_oauth');

    $this->get(route('google-drive.callback', ['state' => $pending['state'], 'code' => 'second-code']))
        ->assertRedirect(route('settings.google-drive.edit'))->assertSessionHas('success');

    $connection = app(GoogleDriveClient::class)->connectionSummary();
    expect($connection['account_email'])->toBe('second-school@example.com');
    Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['client_id'] === 'second-client' && $request['client_secret'] === 'second-secret');
});

it('limits connection checks before another Google request is made', function () {
    $admin = prepareDriveSettings();
    savedSettingsConnection();
    fakeSettingsDrive();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->actingAs($admin)->post(route('settings.google-drive.check'))->assertRedirect();
    }

    $this->post(route('settings.google-drive.check'))->assertTooManyRequests();

    Http::assertSentCount(10);
});
