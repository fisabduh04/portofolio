<?php

use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DokumenStorage;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Http::preventStrayRequests();
});

function documentTables(): void
{
    test()->artisan('migrate', ['--path' => [
        'database/migrations/0001_01_01_000000_create_users_table.php',
        'database/migrations/2024_05_04_110145_create_siswas_table.php',
        'database/migrations/2024_05_04_110159_create_pegawais_table.php',
        'database/migrations/2026_11_29_085159_create_dokumens_table.php',
    ], '--no-interaction' => true])->assertExitCode(0);
}

function documentPdf(): string
{
    return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
}

/** @return array<string, mixed> */
function documentDriveConnection(): array
{
    config(['services.google_drive' => [
        'account_email' => 'school@example.com',
        'client_id' => 'test-client', 'client_secret' => 'test-secret',
        'redirect_uri' => 'https://example.test/integrations/google-drive/callback',
    ]]);
    Storage::fake('document_credentials');
    $data = [
        'client_hash' => hash('sha256', 'test-client'), 'account_id' => 'account123', 'folder_id' => 'folder123',
        'account_email' => 'school@example.com',
        'access_token' => 'test-access', 'refresh_token' => 'test-refresh', 'expires_at' => now()->addHour()->timestamp,
    ];
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode($data)));

    return $data;
}

function documentPrivateMetadata(string $id, bool $folder = false): array
{
    return ['id' => $id, 'shared' => false, 'trashed' => false, 'mimeType' => $folder ? 'application/vnd.google-apps.folder' : 'application/pdf', 'owners' => [['permissionId' => 'account123']]];
}

function documentDriveFake(?string $download = null, bool $uploadFails = false, bool $shared = false): void
{
    Http::fake([
        'https://www.googleapis.com/drive/v3/files?*' => Http::response(['files' => []]),
        'https://www.googleapis.com/drive/v3/files' => Http::response(['id' => 'owner_folder']),
        'https://www.googleapis.com/drive/v3/files/owner_folder*' => Http::response(documentPrivateMetadata('owner_folder', true)),
        'https://www.googleapis.com/drive/v3/files/generateIds*' => Http::response(['ids' => ['remote_doc']]),
        'https://www.googleapis.com/drive/v3/files/folder123*' => Http::response([...documentPrivateMetadata('folder123', true), 'shared' => $shared]),
        'https://www.googleapis.com/drive/v3/files/remote_doc*' => fn (ClientRequest $request) => str_contains($request->url(), 'alt=media')
            ? Http::response($download ?? documentPdf(), 200, ['Content-Type' => 'application/pdf'])
            : Http::response(documentPrivateMetadata('remote_doc')),
        'https://www.googleapis.com/upload/drive/v3/files*' => Http::response($uploadFails ? ['error' => 'unavailable'] : ['id' => 'remote_doc'], $uploadFails ? 503 : 200),
    ]);
}

/** @return array<string, mixed> */
function documentUploadData(Siswa|Pegawai $owner, ?UploadedFile $file = null): array
{
    return [
        'judul' => 'Ijazah Uji', 'kategori' => 'ijazah', 'owner_type' => $owner instanceof Siswa ? 'siswa' : 'pegawai',
        'owner_id' => $owner->id, 'file' => $file ?? UploadedFile::fake()->createWithContent('ijazah.pdf', documentPdf()),
    ];
}

it('limits document permissions to active administrators for every role', function () {
    $document = new Dokumen(['judul' => 'Uji']);
    $document->status = 'ready';
    foreach (['admin', 'kepala', 'operator', 'guru', 'staff', 'bendahara', 'siswa'] as $role) {
        $actor = new User(['role' => $role, 'is_active' => true]);
        foreach (['viewAny', 'create'] as $ability) {
            expect(Gate::forUser($actor)->allows($ability, Dokumen::class))->toBe($role === 'admin');
        }
        foreach (['view', 'update', 'delete'] as $ability) {
            expect(Gate::forUser($actor)->allows($ability, $document))->toBe($role === 'admin');
        }
        $actor->is_active = false;
        expect(Gate::forUser($actor)->allows('viewAny', Dokumen::class))->toBeFalse();
    }
});

it('uploads and downloads a private PDF with exactly one owner and trusted metadata', function (string $type) {
    documentTables();
    documentDriveConnection();
    documentDriveFake();
    $owner = $type === 'siswa' ? Siswa::factory()->create(['nama' => 'Pemilik Uji']) : Pegawai::factory()->create(['name' => 'Pemilik Uji']);
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => 1]);
    $this->actingAs($actor)->post(route('dokumen.store'), documentUploadData($owner))
        ->assertSessionHasNoErrors()->assertRedirect(route('dokumen.index'))->assertSessionHas('success');
    $document = Dokumen::sole();
    expect($document->status)->toBe('ready')
        ->and($document->uploaded_by)->toBe($actor->id)
        ->and($document->storage_file_id)->toBe('remote_doc')
        ->and($document->size_bytes)->toBe(strlen(documentPdf()))
        ->and($document->sha256)->toBe(hash('sha256', documentPdf()));
    expect($document->{$type.'_id'})->toBe($owner->id);
    expect($document->{$type === 'siswa' ? 'pegawai_id' : 'siswa_id'})->toBeNull();
    expect($document->path)->not->toContain('ijazah');
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/upload/drive/')
        && str_contains($request->header('Content-Type')[0], 'multipart/related')
        && str_contains($request->body(), '"parents":["owner_folder"]')
        && ! str_contains($request->body(), '"role":"reader"'));
    Storage::disk('document_credentials')->assertExists('google-drive.enc');
    $this->get(route('dokumen.download', $document))->assertDownload('ijazah-uji_pemilik-uji.pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertStreamedContent(documentPdf());
    $this->get(route('dokumen.download', ['dokumen' => $document->id]))->assertNotFound();
})->with(['siswa', 'pegawai']);

it('reencodes images before uploading and removes appended executable text', function () {
    documentTables();
    documentDriveConnection();
    documentDriveFake();
    $image = UploadedFile::fake()->image('gambar.png', 20, 20);
    $content = file_get_contents($image->getPathname()).'<?php echo "injected"; ?>';
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->post(route('dokumen.store'), documentUploadData(Siswa::factory()->create(), UploadedFile::fake()->createWithContent('gambar.png', $content)))
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $document = Dokumen::sole();
    expect($document->extension)->toBe('jpg')->and($document->mime_type)->toBe('image/jpeg')
        ->and($document->sha256)->not->toBe(hash('sha256', $content));
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/upload/drive/')
        && str_contains($request->body(), 'image/jpeg') && ! str_contains($request->body(), '<?php'));
});

it('rejects invalid formats oversized images and forged storage metadata before contacting Google', function (string $case) {
    documentTables();
    $file = match ($case) {
        'svg' => UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'executable' => UploadedFile::fake()->createWithContent('gambar.jpg', '<?php echo 1;'),
        'extension' => UploadedFile::fake()->createWithContent('berkas.php', documentPdf()),
        'oversize' => UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'),
        'dimensions' => UploadedFile::fake()->image('lebar.jpg', 2049, 1),
        'broken' => UploadedFile::fake()->create('rusak.pdf', 1, 'application/pdf'),
        'receive' => new UploadedFile(__FILE__, 'gagal.pdf', 'application/pdf', UPLOAD_ERR_INI_SIZE, true),
        default => UploadedFile::fake()->createWithContent('ijazah.pdf', documentPdf()),
    };
    $data = documentUploadData(Siswa::factory()->create(), $file);
    if ($case === 'forged') {
        $data['path'] = '../../.env';
    }
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->post(route('dokumen.store'), $data)->assertSessionHasErrors($case === 'forged' ? 'path' : 'file');
    $this->assertDatabaseCount('dokumens', 0);
    Http::assertNothingSent();
})->with(['svg', 'executable', 'extension', 'oversize', 'dimensions', 'broken', 'forged', 'receive']);

it('rejects missing invalid and contradictory ownership', function (string $case) {
    documentTables();
    $data = documentUploadData(Siswa::factory()->create());
    if ($case === 'missing') {
        unset($data['owner_id']);
    }
    if ($case === 'unknown') {
        $data['owner_id'] = 999999;
    }
    if ($case === 'both') {
        $data['pegawai_id'] = Pegawai::factory()->create()->id;
    }
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->post(route('dokumen.store'), $data)->assertSessionHasErrors($case === 'both' ? 'pegawai_id' : 'owner_id');
    $this->assertDatabaseCount('dokumens', 0);
    Http::assertNothingSent();
})->with(['missing', 'unknown', 'both']);

it('denies unauthorized requests including OAuth and owner searches without contacting Google', function () {
    documentTables();
    $document = Dokumen::factory()->create();
    foreach (['kepala', 'operator', 'guru', 'staff', 'siswa', 'bendahara'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => 1]));
        $this->get(route('dokumen.index'))->assertForbidden();
        $this->get(route('dokumen.create'))->assertForbidden();
        $this->get(route('dokumen.download', $document))->assertForbidden();
        $this->get(route('dokumen.edit', $document))->assertForbidden();
        $this->get(route('dokumen.owners', ['owner_type' => 'siswa', 'search' => 'ab']))->assertForbidden();
        $this->post(route('dokumen.store'), [])->assertForbidden();
        $this->put(route('dokumen.update', $document), [])->assertForbidden();
        $this->delete(route('dokumen.destroy', $document))->assertForbidden();
        $this->post(route('dokumen.restore', $document))->assertForbidden();
        $this->post(route('dokumen.recover', $document))->assertForbidden();
        $this->post(route('google-drive.connect'))->assertForbidden();
        $this->get(route('google-drive.callback'))->assertForbidden();
    }
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 0]))
        ->get(route('dokumen.index'))->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('soft deletes and restores with an audit actor while retaining the private file', function () {
    documentTables();
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => 1]);
    $document = Dokumen::factory()->create();
    $this->actingAs($actor)->delete(route('dokumen.destroy', $document))->assertRedirect()->assertSessionHas('success');
    $this->assertSoftDeleted($document);
    expect($document->fresh()->deleted_by)->toBe($actor->id);
    $this->get(route('dokumen.download', $document))->assertNotFound();
    $this->post(route('dokumen.restore', $document))->assertRedirect()->assertSessionHas('success');
    expect($document->fresh()->trashed())->toBeFalse()->and($document->fresh()->deleted_by)->toBeNull();
    expect($document->fresh()->storage_file_id)->toBe($document->storage_file_id);
    Http::assertNothingSent();
});

it('updates only the title and category while retaining ownership storage and upload actor', function () {
    documentTables();
    $document = Dokumen::factory()->create();
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->put(route('dokumen.update', $document), ['judul' => 'Nama Baru', 'kategori' => 'identitas'])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('dokumens', ['id' => $document->id, 'judul' => 'Nama Baru', 'kategori' => 'identitas',
        'uploaded_by' => $document->uploaded_by, 'siswa_id' => $document->siswa_id, 'storage_file_id' => $document->storage_file_id]);
    $this->put(route('dokumen.update', $document), ['judul' => 'Serangan', 'kategori' => 'identitas', 'siswa_id' => 999])
        ->assertSessionHasErrors('siswa_id');
    expect($document->fresh()->judul)->toBe('Nama Baru');
    Http::assertNothingSent();
});

it('keeps an interrupted upload auditable and verifies it before enabling downloads', function () {
    documentTables();
    documentDriveConnection();
    documentDriveFake(uploadFails: true);
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->post(route('dokumen.store'), documentUploadData(Siswa::factory()->create()))->assertSessionHas('error');
    $document = Dokumen::sole();
    expect($document->status)->toBe('failed');
    $this->get(route('dokumen.download', $document))->assertForbidden();
    documentDriveFake();
    $this->post(route('dokumen.recover', $document))->assertSessionHas('success');
    expect($document->fresh()->status)->toBe('ready');
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'alt=media'));
});

it('refuses downloads when Drive content or sharing no longer matches the private archive', function (string $case) {
    documentTables();
    documentDriveConnection();
    documentDriveFake($case === 'changed' ? '%PDF-changed' : null, shared: $case === 'shared');
    $document = Dokumen::factory()->create(['storage_file_id' => 'remote_doc', 'size_bytes' => strlen(documentPdf()), 'sha256' => hash('sha256', documentPdf())]);
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->get(route('dokumen.download', $document))->assertRedirect(route('dokumen.index'))->assertSessionHas('error');
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'files/folder123'));
})->with(['changed', 'shared']);

it('lists filters escapes names and limits owner search results without exposing storage identifiers', function () {
    documentTables();
    $student = Siswa::factory()->create(['nama' => 'Siswa <script>buruk</script>', 'nipd' => '001234']);
    $document = Dokumen::factory()->create(['siswa_id' => $student->id, 'judul' => 'Ijazah <script>buruk</script>']);
    $employee = Pegawai::factory()->create(['name' => 'Pegawai Uji']);
    Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $employee->id, 'judul' => 'Pegawai']);
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => 1]))
        ->get(route('dokumen.index', ['owner_type' => 'siswa', 'search' => 'Ijazah']))
        ->assertOk()->assertSee('Ijazah &lt;script&gt;buruk&lt;/script&gt;', false)
        ->assertDontSee('<script>buruk</script>', false)->assertDontSee($document->storage_file_id)
        ->assertViewHas('dokumens', fn ($rows): bool => $rows->modelKeys() === [$document->id]);
    Siswa::factory()->count(24)->create(['nama' => 'Siswa Uji']);
    $this->getJson(route('dokumen.owners', ['owner_type' => 'siswa', 'search' => 'Siswa']))->assertOk()->assertJsonCount(20, 'owners');
    $this->getJson(route('dokumen.owners', ['owner_type' => 'pegawai', 'search' => 'Pegawai']))->assertJsonPath('owners.0.id', $employee->id);
    $this->get(route('dokumen.create'))->assertOk()->assertSee('data-owner-url', false);
    $this->get(route('dokumen.edit', $document))->assertOk()->assertSee('Ubah informasi dokumen');
    Http::assertNothingSent();
});

it('enforces ownership in the database and preserves archived student history', function () {
    documentTables();
    $document = Dokumen::factory()->create();
    $pegawai = Pegawai::factory()->create();
    expect(fn () => DB::table('dokumens')->where('id', $document->id)->update(['siswa_id' => null]))->toThrow(QueryException::class);
    expect(fn () => DB::table('dokumens')->where('id', $document->id)->update(['pegawai_id' => $pegawai->id]))->toThrow(QueryException::class);
    $document->delete();
    expect(fn () => $document->siswa->delete())->toThrow(QueryException::class);
    Http::assertNothingSent();
});

it('redirects unauthenticated users to login before any document access', function () {
    $this->get(route('dokumen.index'))->assertRedirect(route('login'));
    $this->post(route('dokumen.store'), [])->assertRedirect(route('login'));
    $this->post(route('google-drive.connect'))->assertRedirect(route('login'));
    Http::assertNothingSent();
});

it('names downloaded files with the document title and the correct owners name', function (string $type, string $title, string $ownerName, string $expected) {
    $owner = $type === 'siswa' ? Siswa::factory()->create(['nama' => $ownerName]) : Pegawai::factory()->create(['name' => $ownerName]);
    $document = Dokumen::factory()->create([
        'siswa_id' => $type === 'siswa' ? $owner->id : null,
        'pegawai_id' => $type === 'pegawai' ? $owner->id : null,
        'judul' => $title,
    ]);
    $this->mock(DokumenStorage::class)->shouldReceive('download')->once()
        ->withArgs(fn (Dokumen $item): bool => $item->is($document))->andReturn(documentPdf());

    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
        ->get(route('dokumen.download', $document))
        ->assertDownload($expected)->assertStreamedContent(documentPdf())
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($document->fresh()->original_name)->toBe('dokumen.pdf');
    Http::assertNothingSent();
})->with([
    ['siswa', 'Kartu Keluarga', 'Muhammad Arya Syuhenta', 'kartu-keluarga_muhammad-arya-syuhenta.pdf'],
    ['pegawai', 'Ijazah', 'Nur Azizah', 'ijazah_nur-azizah.pdf'],
    ['pegawai', 'Sertifikat', 'Élodie André', 'sertifikat_elodie-andre.pdf'],
    ['siswa', '///', '***', 'dokumen_pemilik.pdf'],
    ['pegawai', str_repeat('a', 150), str_repeat('b', 220), str_repeat('a', 90).'_'.str_repeat('b', 100).'.pdf'],
]);
