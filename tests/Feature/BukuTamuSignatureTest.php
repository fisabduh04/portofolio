<?php

use App\Models\BukuTamu;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Storage::fake('document_credentials');
    Http::preventStrayRequests();
    config(['cache.default' => 'array', 'services.google_drive' => [
        'client_id' => 'signature-test-client', 'client_secret' => 'signature-test-secret', 'account_email' => 'school@example.com',
    ]]);
});

/** @return array<string, mixed> */
function signedVisitPayload(): array
{
    return ['jenis' => 'umum', 'penerima' => 'lainnya', 'penerima_lainnya' => 'Tata Usaha', 'submission_key' => (string) Str::uuid(), 'nama' => 'Tamu Pengujian', 'kategori' => 'umum',
        'tujuan' => 'Tata Usaha', 'keperluan' => 'Administrasi', 'jumlah_orang' => 1, 'consent' => '1',
        'signature' => json_encode([[[30, 40], [160, 90], [320, 70]]]), 'signature_consent' => '1'];
}

/** @return object{contents: string, folders: array, uploads: int, fail: bool, shared: bool} */
function fakeSignatureDrive(): object
{
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'signature-test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'signature_owner', 'folder_id' => 'signature_root', 'access_token' => 'test-access',
        'refresh_token' => 'test-refresh', 'expires_at' => now()->addHour()->timestamp,
    ])));
    $state = (object) ['contents' => '', 'folders' => [], 'uploads' => 0, 'fail' => false, 'shared' => false, 'generated' => 0, 'files' => [], 'failGuardian' => false];
    Http::fake([
        'https://www.googleapis.com/upload/drive/v3/files*' => function (ClientRequest $request) use ($state) {
            $state->uploads++;
            preg_match('/Content-Type: image\/png\r\n\r\n(.*)\r\n--[^\r\n]+--\r\n$/s', $request->body(), $image);
            $state->contents = $image[1] ?? '';

            preg_match('/\r\n\r\n(\{[^\r\n]+\})\r\n/', $request->body(), $metadata);
            $id = json_decode($metadata[1], true)['id'];
            $state->files[$id] = $state->contents;

            return $state->fail || ($state->failGuardian && $id === 'guardian_signature_file') ? Http::response([], 503) : Http::response(['id' => $id]);
        },
        'https://www.googleapis.com/drive/v3/*' => function (ClientRequest $request) use ($state) {
            $path = basename(parse_url($request->url(), PHP_URL_PATH));
            if ($path === 'generateIds') {
                return Http::response(['ids' => [++$state->generated === 1 ? 'signature_file' : 'guardian_signature_file']]);
            }
            if ($path === 'files' && $request->method() === 'GET') {
                return Http::response(['files' => []]);
            }
            if ($path === 'files' && $request->method() === 'POST') {
                $id = 'signature_folder_'.count($state->folders);
                $state->folders[] = $request->data();

                return Http::response(['id' => $id]);
            }
            if (($request->data()['alt'] ?? null) === 'media') {
                return Http::response($state->generated === 1 ? $state->contents : $state->files[$path], 200, ['Content-Type' => 'image/png']);
            }

            return Http::response(['id' => $path, 'shared' => $state->shared, 'trashed' => false,
                'owners' => [['permissionId' => 'signature_owner']],
                'mimeType' => in_array($path, ['signature_file', 'guardian_signature_file'], true) ? 'image/png' : 'application/vnd.google-apps.folder']);
        },
    ]);

    return $state;
}

it('saves screen signatures privately for both public and assisted visits and never duplicates uploads', function (bool $manual) {
    $state = fakeSignatureDrive();
    $data = signedVisitPayload();
    $route = 'buku-tamu.public.store';
    if ($manual) {
        $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
        $route = 'buku-tamu.store';
    }
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
        ->post(route($route), $data)->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route($route), $data)->assertRedirect()->assertSessionHasNoErrors();
    $visit = BukuTamu::firstOrFail();
    expect($visit->signature_status)->toBe('ready');
    expect($visit->signature_consent_at)->not->toBeNull();
    expect($visit->sumber)->toBe($manual ? 'petugas' : 'mandiri');
    expect($state->uploads)->toBe(1);
    expect($state->folders[0]['name'])->toBe('Buku Tamu Sekolah');
    expect($state->folders[1]['name'])->toBe('Tanda Tangan');
    expect(getimagesizefromstring($state->contents)[0])->toBe(800);
    expect(getimagesizefromstring($state->contents)[1])->toBe(240);
    expect(substr($state->contents, 0, 8))->toBe("\x89PNG\r\n\x1a\n");
    expect($visit->toArray())->not->toHaveKey('signature_file_id')->not->toHaveKey('signature_sha256')->not->toHaveKey('signature');
    $this->assertDatabaseCount('buku_tamus', 1);
    Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '/permissions'));
})->with([false, true]);

it('rejects malformed blank oversized or out of bounds signatures without saving or flashing the strokes', function (string $invalid) {
    $data = signedVisitPayload();
    $field = 'signature';
    switch ($invalid) {
        case 'blank': $data['signature'] = '[]';
            break;
        case 'image_url': $data['signature'] = 'data:image/png;base64,AAAA';
            break;
        case 'bounds': $data['signature'] = '[[[0,0],[801,0]]]';
            break;
        case 'types': $data['signature'] = '[[[0,0],["100",40]]]';
            break;
        case 'short': $data['signature'] = '[[[10,10],[10,10]]]';
            break;
        case 'too_many': $data['signature'] = json_encode([array_fill(0, 2001, [10, 10])]);
            break;
        case 'too_long': $data['signature'] = str_repeat('a', 100001);
            break;
        case 'consent': unset($data['signature_consent']);
            $field = 'signature_consent';
            break;
        case 'forged_id': $data['signature_file_id'] = 'untrusted_file';
            $field = 'signature_file_id';
            break;
    }
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
        ->post(route('buku-tamu.public.store'), $data)->assertSessionHasErrors($field)->assertSessionMissing('_old_input.signature');
    $this->assertDatabaseCount('buku_tamus', 0);
    Http::assertNothingSent();
})->with(['blank', 'image_url', 'bounds', 'types', 'short', 'too_many', 'too_long', 'consent', 'forged_id']);

it('limits access to stored signatures and recovery endpoints to active management', function (string $role) {
    $visit = BukuTamu::factory()->create(['signature_status' => 'ready']);
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => 1]));
    $this->get(route('buku-tamu.signature', $visit))->assertForbidden();
    $this->post(route('buku-tamu.signature.recover', $visit))->assertForbidden();
    $this->get(route('buku-tamu.signature', ['bukuTamu' => $visit, 'penanda_tangan' => 'wali']))->assertForbidden();
    $this->post(route('buku-tamu.signature.recover', ['bukuTamu' => $visit, 'penanda_tangan' => 'wali']))->assertForbidden();
    Http::assertNothingSent();
})->with(['guru', 'staff', 'bendahara', 'siswa']);

it('serves verified signatures without caching and refuses changed or shared Drive content', function () {
    $state = fakeSignatureDrive();
    $data = signedVisitPayload();
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])->post(route('buku-tamu.public.store'), $data)->assertRedirect();
    $visit = BukuTamu::firstOrFail();
    $this->get(route('buku-tamu.signature', $visit))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    $this->get(route('buku-tamu.show', $visit))->assertOk()->assertSee(route('buku-tamu.signature', $visit), false);
    $this->get(route('buku-tamu.signature', $visit))->assertOk()->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Cache-Control', 'no-store, private')->assertContent($state->contents);
    $state->shared = true;
    $this->get(route('buku-tamu.signature', $visit))->assertStatus(503);
    $state->shared = false;
    $state->contents = 'modified';
    $this->get(route('buku-tamu.signature', $visit))->assertStatus(503);
});

it('preserves a visit when signature upload fails and reconciles the same stored id', function () {
    $state = fakeSignatureDrive();
    $state->fail = true;
    $data = signedVisitPayload();
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])->post(route('buku-tamu.public.store'), $data)
        ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('signature_warning', true);
    $visit = BukuTamu::firstOrFail();
    expect($visit->signature_file_id)->toBe('signature_file');
    expect($visit->signature_status)->toBe('failed');
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]))
        ->post(route('buku-tamu.signature.recover', $visit))->assertSessionHas('success');
    expect($visit->fresh()->signature_status)->toBe('ready');
    expect($state->uploads)->toBe(1);
    $this->assertDatabaseHas('buku_tamu_logs', ['buku_tamu_id' => $visit->id, 'action' => 'tanda_tangan_diverifikasi']);
});

it('shows an optional screen pad on both forms and prevents replacing a signature during data corrections', function () {
    $this->get(route('buku-tamu.public.create'))->assertOk()->assertSee('data-guest-signature', false)->assertSee('Hapus / Ulangi');
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $this->actingAs($actor)->get(route('buku-tamu.create'))->assertOk()->assertSee('data-guest-signature', false)->assertSee('Minta pemilik tanda tangan');
    $visit = BukuTamu::factory()->create();
    $this->get(route('buku-tamu.edit', $visit))->assertOk()->assertDontSee('data-guest-signature', false);
    $this->put(route('buku-tamu.update', $visit), [...$visit->only(BukuTamu::EDITABLE), 'jenis' => $visit->jenis, 'version' => 0,
        'signature' => signedVisitPayload()['signature']])->assertSessionHasErrors('signature');
    expect($visit->fresh()->signature_file_id)->toBeNull();
    Http::assertNothingSent();
});

it('stores separate BK student and guardian signatures and recovers only the failed guardian upload', function () {
    $state = fakeSignatureDrive();
    $state->failGuardian = true;
    $data = [...signedVisitPayload(), 'jenis' => 'bk', 'kategori' => 'siswa', 'nama_wali' => 'Wali Pengujian', 'kelas_siswa' => 'XI A',
        'guardian_signature' => '[[[50,80],[200,60],[400,100]]]', 'guardian_signature_consent' => '1'];
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
        ->post(route('buku-tamu.public.store'), $data)->assertSessionHasNoErrors()->assertSessionHas('signature_warning', true);
    $visit = BukuTamu::firstOrFail();
    expect($visit->signature_status)->toBe('ready');
    expect($visit->guardian_signature_status)->toBe('failed');
    expect($visit->signature_file_id)->toBe('signature_file');
    expect($visit->guardian_signature_file_id)->toBe('guardian_signature_file');
    expect($visit->guardian_signature_consent_at)->not->toBeNull();
    expect($visit->guardian_signature_sha256)->not->toBe($visit->signature_sha256);
    expect($visit->toArray())->not->toHaveKey('guardian_signature_file_id')->not->toHaveKey('guardian_signature_sha256');
    $this->post(route('buku-tamu.public.store'), $data)->assertSessionHasNoErrors();
    expect($state->uploads)->toBe(2);
    $guardianRoute = ['bukuTamu' => $visit, 'penanda_tangan' => 'wali'];
    $this->get(route('buku-tamu.signature', $guardianRoute))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    $this->get(route('buku-tamu.signature', $guardianRoute))->assertNotFound();
    $this->post(route('buku-tamu.signature.recover', $guardianRoute))->assertSessionHas('success');
    expect($visit->fresh()->guardian_signature_status)->toBe('ready');
    expect($visit->fresh()->signature_status)->toBe('ready');
    $this->get(route('buku-tamu.show', $visit))->assertOk()->assertSee('Tanda tangan siswa')->assertSee('Tanda tangan wali siswa');
    $this->get(route('buku-tamu.signature', $guardianRoute))->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertContent($state->files['guardian_signature_file']);
    $this->get(route('buku-tamu.signature', $visit))->assertOk()->assertContent($state->files['signature_file']);
    $state->shared = true;
    $this->get(route('buku-tamu.signature', $guardianRoute))->assertStatus(503);
    $this->assertDatabaseCount('buku_tamus', 1);
    Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '/permissions'));
});

it('rejects invalid guardian signatures and missing consent without storing or flashing either signature', function () {
    foreach (['invalid', 'consent', 'metadata'] as $failure) {
        $data = [...signedVisitPayload(), 'jenis' => 'bk', 'kategori' => 'siswa', 'nama_wali' => 'Wali Pengujian', 'kelas_siswa' => 'XI A',
            'guardian_signature' => '[[[50,80],[200,60]]]', 'guardian_signature_consent' => '1'];
        $field = 'guardian_signature';
        if ($failure === 'invalid') {
            $data['guardian_signature'] = '[[[0,0],[801,40]]]';
        } elseif ($failure === 'consent') {
            unset($data['guardian_signature_consent']);
            $field = 'guardian_signature_consent';
        } else {
            $data['guardian_signature_file_id'] = 'forged-file';
            $field = 'guardian_signature_file_id';
        }
        $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
            ->post(route('buku-tamu.public.store'), $data)->assertSessionHasErrors($field)
            ->assertSessionMissing('_old_input.signature')->assertSessionMissing('_old_input.guardian_signature');
    }
    $this->assertDatabaseCount('buku_tamus', 0);
    Http::assertNothingSent();
});
