<?php

use App\Enums\UserRole;
use App\Models\BukuTamu;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah(['nama_sekolah' => 'Sekolah Pengujian']));
    Http::preventStrayRequests();
    Storage::fake('document_credentials');
    config(['cache.default' => 'array', 'services.google_drive' => [
        'client_id' => 'guest-test-client', 'client_secret' => 'guest-test-secret', 'account_email' => 'school@example.com',
    ]]);
});

/** @return array<string, mixed> */
function guestVisitPayload(): array
{
    return ['jenis' => 'umum', 'penerima' => 'lainnya', 'penerima_lainnya' => 'Tata Usaha', 'submission_key' => (string) Str::uuid(), 'nama' => 'Tamu Pengujian', 'kategori' => 'wali',
        'telepon' => '081234567890', 'asal' => 'Wilayah Sekolah', 'tujuan' => 'Tata Usaha',
        'keperluan' => 'Konsultasi administrasi', 'jumlah_orang' => 1, 'consent' => '1'];
}

/** @return object{uploads: array<string, array>, folders: array, contents: string, failUpload: bool, shared: bool} */
function fakeGuestDrive(): object
{
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'guest-test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'owner123', 'folder_id' => 'root123', 'access_token' => 'fake-access',
        'refresh_token' => 'fake-refresh', 'expires_at' => now()->addHour()->timestamp,
    ])));
    $state = (object) ['uploads' => [], 'folders' => [], 'contents' => '', 'failUpload' => false, 'shared' => false];
    Http::fake([
        'https://www.googleapis.com/upload/drive/v3/files*' => function (ClientRequest $request) use ($state) {
            preg_match('/\r\n\r\n(\{[^\r\n]+\})\r\n/', $request->body(), $match);
            $meta = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
            $state->uploads[$meta['id']] = $meta;
            preg_match('/Content-Type: image\/jpeg\r\n\r\n(.*)\r\n--[^\r\n]+--\r\n$/s', $request->body(), $image);
            $state->contents = $image[1] ?? '';

            return $state->failUpload ? Http::response([], 503) : Http::response(['id' => $meta['id']]);
        },
        'https://www.googleapis.com/drive/v3/*' => function (ClientRequest $request) use ($state) {
            $path = basename(parse_url($request->url(), PHP_URL_PATH));
            if ($path === 'generateIds') {
                return Http::response(['ids' => ['guest_photo_123']]);
            }
            if ($path === 'files' && $request->method() === 'GET') {
                return Http::response(['files' => $state->folders]);
            }
            if ($path === 'files' && $request->method() === 'POST') {
                $state->folders[] = [...$request->data(), 'id' => 'guest_folder_123'];

                return Http::response(['id' => 'guest_folder_123']);
            }
            if (($request->data()['alt'] ?? null) === 'media') {
                return Http::response($state->contents, 200, ['Content-Type' => 'image/jpeg']);
            }

            return Http::response(['id' => $path, 'shared' => $state->shared, 'trashed' => false,
                'owners' => [['permissionId' => 'owner123']],
                'mimeType' => $path === 'guest_photo_123' ? 'image/jpeg' : 'application/vnd.google-apps.folder']);
        },
    ]);

    return $state;
}

it('restricts guestbook management and its sidebar menu to active management roles', function () {
    foreach (UserRole::cases() as $role) {
        $user = new User(['role' => $role, 'is_active' => true]);
        expect(Gate::forUser($user)->allows('manage-buku-tamu'))->toBe($role->isManagement());
        $user->is_active = false;
        expect(Gate::forUser($user)->allows('manage-buku-tamu'))->toBeFalse();
    }
    $operator = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $this->actingAs($operator)->get(route('buku-tamu.index'))->assertOk()->assertSee('Buku Tamu Umum')
        ->assertSee(route('buku-tamu.index'), false)->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs(User::factory()->create(['role' => 'guru', 'is_active' => 1]));
    $sidebar = view('components.layout.sidebar')->render();
    expect($sidebar)->not->toContain(route('buku-tamu.index'));
});

it('blocks all management endpoints for lower roles even with a known visit identifier', function (string $role) {
    $visit = BukuTamu::factory()->create(['photo_status' => 'ready']);
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => 1]));
    foreach (['index', 'create', 'qr', 'export'] as $action) {
        $this->get(route('buku-tamu.'.$action))->assertForbidden();
    }
    foreach (['show', 'edit', 'photo'] as $action) {
        $this->get(route('buku-tamu.'.$action, $visit))->assertForbidden();
    }
    foreach (['receive', 'complete', 'photo.recover', 'photo.store'] as $action) {
        $this->post(route('buku-tamu.'.$action, $visit))->assertForbidden();
    }
    $this->post(route('buku-tamu.store'), guestVisitPayload())->assertForbidden();
    $this->put(route('buku-tamu.update', $visit), guestVisitPayload())->assertForbidden();
    $this->assertDatabaseCount('buku_tamus', 1);
    Http::assertNothingSent();
})->with(['guru', 'staff', 'bendahara', 'siswa']);

it('requires authentication and rejects an inactive operator', function () {
    $this->get(route('buku-tamu.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 0]))
        ->get(route('buku-tamu.index'))->assertRedirect(route('login'));
    $this->assertDatabaseCount('buku_tamus', 0);
});

it('allows public registration without exposing other visitors or the employee directory', function () {
    $privateVisit = BukuTamu::factory()->create(['nama' => 'Nama Tamu Rahasia']);
    $employee = Pegawai::factory()->create(['name' => 'Pegawai Internal Rahasia']);
    $form = $this->get(route('buku-tamu.public.create'))->assertOk()
        ->assertDontSee($privateVisit->nama)->assertDontSee($employee->name)->assertDontSee('name="pegawai_id"', false);
    $data = [...guestVisitPayload(), 'submission_key' => $form->viewData('submissionKey')];
    $this->post(route('buku-tamu.public.store'), $data)->assertRedirect(route('buku-tamu.public.create'));
    $visit = BukuTamu::where('submission_key', $data['submission_key'])->firstOrFail();
    expect($visit->status)->toBe('menunggu');
    expect($visit->sumber)->toBe('mandiri');
    expect($visit->created_by)->toBeNull();
    expect($visit->keluar_at)->toBeNull();
    $this->assertDatabaseCount('buku_tamu_logs', 1);
    $this->get(route('buku-tamu.show', $visit))->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('records a manual visit with the actual operator and prevents duplicate form submissions', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $employee = Pegawai::factory()->create(['aktif' => 'Aktif']);
    $form = $this->actingAs($actor)->get(route('buku-tamu.create'))->assertOk()->assertSee('Penerima tamu')->assertDontSee($employee->name);
    $data = [...guestVisitPayload(), 'submission_key' => $form->viewData('submissionKey'), 'penerima' => 'kepala_sekolah'];
    $this->post(route('buku-tamu.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $this->post(route('buku-tamu.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $visit = BukuTamu::firstOrFail();
    expect($visit->tujuan)->toBe('Kepala Sekolah');
    expect($visit->status)->toBe('diterima');
    expect($visit->created_by)->toBe($actor->id);
    expect($visit->received_by)->toBe($actor->id);
    expect($visit->sumber)->toBe('petugas');
    $this->assertDatabaseCount('buku_tamus', 1);
    $this->assertDatabaseCount('buku_tamu_logs', 1);
    Http::assertNothingSent();
});

it('validates public inputs and refuses forged internal fields', function (string $invalid) {
    $data = guestVisitPayload();
    $errors = [$invalid];
    switch ($invalid) {
        case 'consent': unset($data['consent']);
            break;
        case 'submission_key': break;
        case 'nama': $data['nama'] = '';
            break;
        case 'kategori': $data['kategori'] = 'unknown';
            break;
        case 'jumlah_orang': $data['jumlah_orang'] = 0;
            break;
        case 'foto': $data['foto'] = UploadedFile::fake()->create('malware.svg', 1, 'image/svg+xml');
            $data['photo_consent'] = 1;
            break;
        case 'photo_consent': $data['foto'] = UploadedFile::fake()->image('tamu.jpg', 30, 30);
            break;
        case 'website': $data['website'] = 'spam';
            break;
        default: $data[$invalid] = $invalid === 'pegawai_id' ? 123 : 'forged';
    }
    if ($invalid !== 'submission_key') {
        $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]]);
    }
    $this->postJson(route('buku-tamu.public.store'), $data)->assertUnprocessable()->assertInvalid($errors);
    $this->assertDatabaseCount('buku_tamus', 0);
    Http::assertNothingSent();
})->with(['nama', 'kategori', 'jumlah_orang', 'consent', 'submission_key', 'foto', 'photo_consent', 'website', 'status', 'created_by', 'photo_file_id', 'pegawai_id', 'datang_at']);

it('accepts and completes a visit once without changing the original checkout time', function () {
    $this->freezeTime();
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $visit = BukuTamu::factory()->create();
    $this->actingAs($actor)->post(route('buku-tamu.complete', $visit))->assertSessionHasErrors('status');
    expect($visit->fresh()->keluar_at)->toBeNull();
    $this->post(route('buku-tamu.receive', $visit))->assertSessionHasNoErrors();
    $this->post(route('buku-tamu.complete', $visit))->assertSessionHasNoErrors();
    $time = $visit->fresh()->keluar_at->toDateTimeString();
    $this->travel(2)->minutes();
    $this->post(route('buku-tamu.complete', $visit))->assertSessionHasNoErrors();
    expect($visit->fresh()->keluar_at->toDateTimeString())->toBe($time);
    expect($visit->fresh()->completed_by)->toBe($actor->id);
    $this->assertDatabaseCount('buku_tamu_logs', 2);
});

it('audits corrections and rejects an outdated edit form', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $visit = BukuTamu::factory()->create(['nama' => 'Nama Awal']);
    $data = [...$visit->only(BukuTamu::EDITABLE), 'jenis' => $visit->jenis, 'nama' => 'Nama Dikoreksi', 'version' => 0];
    $this->actingAs($actor)->put(route('buku-tamu.update', $visit), $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('buku_tamus', ['id' => $visit->id, 'nama' => 'Nama Dikoreksi', 'version' => 1]);
    expect($visit->logs()->first()->changes['nama'])->toEqual(['before' => 'Nama Awal', 'after' => 'Nama Dikoreksi']);
    $this->put(route('buku-tamu.update', $visit), [...$data, 'nama' => 'Usang'])->assertSessionHasErrors('version');
    expect($visit->fresh()->nama)->toBe('Nama Dikoreksi');
    $this->assertDatabaseCount('buku_tamu_logs', 1);
});

it('filters private reports and escapes visitor text in detail and print views', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $visit = BukuTamu::factory()->create(['nama' => '<script>alert(1)</script>', 'datang_at' => now()]);
    $other = BukuTamu::factory()->create(['nama' => 'Luar Periode', 'datang_at' => now()->subYear()]);
    $this->actingAs($actor)->get(route('buku-tamu.index'))->assertOk()->assertSee(e($visit->nama), false)->assertDontSee($visit->nama, false)->assertDontSee($other->nama);
    $this->get(route('buku-tamu.show', $visit))->assertOk()->assertDontSee($visit->nama, false)->assertSee(e($visit->nama), false);
    $this->get(route('buku-tamu.edit', $visit))->assertOk()->assertSee('Simpan koreksi');
    $this->get(route('buku-tamu.export', ['format' => 'print']))->assertOk()->assertSee(e($visit->nama), false)->assertDontSee($visit->nama, false)->assertDontSee($other->nama);
    $this->get(route('buku-tamu.index', ['status' => 'unknown']))->assertSessionHasErrors('status');
});

it('exports actual Excel cells as text to prevent spreadsheet formula injection', function () {
    $visit = BukuTamu::factory()->create(['nama' => '=1+1', 'telepon' => '+628123456789']);
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $response = $this->actingAs($actor)->get(route('buku-tamu.export'))->assertOk()->assertDownload();
    $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());
    expect($spreadsheet->getActiveSheet()->getCell('B2')->getValue())->toBe('=1+1');
    expect($spreadsheet->getActiveSheet()->getCell('B2')->getDataType())->toBe('s');
    expect($spreadsheet->getActiveSheet()->getCell('D2')->getValue())->toBe('+628123456789');
    $spreadsheet->disconnectWorksheets();
});

it('provides a printable reusable QR with the school identity and configured logo', function (?string $logo) {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $school = new Sekolah(['nama_sekolah' => 'Sekolah QR & Pengujian', 'alamat' => 'Jalan Pendidikan 12', 'logo' => $logo]);
    View::share('sekolah', $school);

    $response = $this->actingAs($actor)->get(route('buku-tamu.qr'));

    $response->assertOk()
        ->assertSee(route('buku-tamu.public.create'), false)->assertSee('data:image/svg+xml;base64,', false)
        ->assertSee('Tidak membawa HP?')->assertSee('Sekolah QR & Pengujian')->assertSee('Jalan Pendidikan 12')
        ->assertSee('src="'.$school->logo_url.'"', false)
        ->assertSee('alt="Logo Sekolah QR &amp; Pengujian"', false)
        ->assertSee('download="qr-buku-tamu.svg"', false)->assertSee('window.print()', false);
    Http::assertNothingSent();
})->with([
    'uploaded logo' => 'sekolah/logo-pengujian.png',
    'external logo' => 'https://school.example/logo.png',
    'default logo' => null,
]);

it('keeps documentation private in a dedicated Drive folder and verifies downloaded bytes', function () {
    $state = fakeGuestDrive();
    $data = [...guestVisitPayload(), 'foto' => UploadedFile::fake()->image('private-name.png', 50, 50), 'photo_consent' => 1];
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
        ->post(route('buku-tamu.public.store'), $data)->assertRedirect(route('buku-tamu.public.create'))->assertSessionHasNoErrors();
    $visit = BukuTamu::firstOrFail();
    expect($visit->photo_status)->toBe('ready');
    expect($visit->photo_consent_at)->not->toBeNull();
    expect($state->folders[0]['name'])->toBe('Buku Tamu Sekolah');
    expect($state->uploads[$visit->photo_file_id]['parents'])->toBe(['guest_folder_123']);
    expect($state->uploads[$visit->photo_file_id]['name'])->not->toContain('private-name');
    expect(substr($state->contents, 0, 2))->toBe("\xFF\xD8");
    Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '/permissions'));
    $this->get(route('buku-tamu.photo', $visit))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]))
        ->get(route('buku-tamu.photo', $visit))->assertOk()->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('Cache-Control', 'no-store, private')->assertContent($state->contents);
    $state->contents = 'changed';
    $this->get(route('buku-tamu.photo', $visit))->assertStatus(503);
    $state->shared = true;
    $this->get(route('buku-tamu.photo', $visit))->assertStatus(503);
});

it('preserves the visit and preallocated file id on Drive failure and safely reconciles an ambiguous upload', function () {
    $state = fakeGuestDrive();
    $state->failUpload = true;
    $data = [...guestVisitPayload(), 'foto' => UploadedFile::fake()->image('photo.jpg', 30, 30), 'photo_consent' => 1];
    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
        ->post(route('buku-tamu.public.store'), $data)->assertSessionHasNoErrors()->assertSessionHas('photo_warning', true);
    $visit = BukuTamu::firstOrFail();
    expect($visit->photo_status)->toBe('failed');
    expect($visit->photo_file_id)->toBe('guest_photo_123');
    $this->assertDatabaseCount('buku_tamus', 1);
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    $this->post(route('buku-tamu.photo.recover', $visit))->assertSessionHas('success');
    expect($visit->fresh()->photo_status)->toBe('ready');
    $this->assertDatabaseHas('buku_tamu_logs', ['buku_tamu_id' => $visit->id, 'action' => 'foto_diverifikasi']);
});

it('limits public submissions even when a bot repeatedly sends invalid data', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->postJson(route('buku-tamu.public.store'), [])->assertUnprocessable();
    }
    $this->postJson(route('buku-tamu.public.store'), [])->assertTooManyRequests();
    $this->assertDatabaseCount('buku_tamus', 0);
    Http::assertNothingSent();
});

it('enforces CSRF protection outside the testing shortcut', function () {
    $this->app->instance('env', 'production');
    try {
        $this->post(route('buku-tamu.public.store'), guestVisitPayload())->assertStatus(419);
    } finally {
        $this->app->instance('env', 'testing');
    }
    $this->assertDatabaseCount('buku_tamus', 0);
    Http::assertNothingSent();
});

it('allows an operator to add an optional photo later but never overwrite a linked Drive file', function () {
    $state = fakeGuestDrive();
    $visit = BukuTamu::factory()->create();
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    $this->post(route('buku-tamu.photo.store', $visit), [
        'foto' => UploadedFile::fake()->image('documentation.jpg', 30, 30), 'photo_consent' => 1,
    ])->assertSessionHasNoErrors()->assertSessionHas('success');
    expect($visit->fresh()->photo_status)->toBe('ready');
    $this->assertDatabaseHas('buku_tamu_logs', ['buku_tamu_id' => $visit->id, 'action' => 'foto_diunggah']);
    $count = count($state->uploads);
    $this->post(route('buku-tamu.photo.store', $visit), [
        'foto' => UploadedFile::fake()->image('replacement.jpg', 30, 30), 'photo_consent' => 1,
    ])->assertSessionHasErrors('foto');
    expect(count($state->uploads))->toBe($count);
});
