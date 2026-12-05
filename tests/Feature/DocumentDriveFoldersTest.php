<?php

use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DokumenStorage;
use App\Services\GoogleDriveClient;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Http::preventStrayRequests();
    config(['cache.default' => 'array', 'services.google_drive' => [
        'client_id' => 'folder-test-client', 'client_secret' => 'folder-test-secret', 'account_email' => 'school@example.com',
    ]]);
});

function archiveFolderDrive(): object
{
    Storage::fake('document_credentials');
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'folder-test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'account123', 'folder_id' => 'root123', 'access_token' => 'fake-access',
        'refresh_token' => 'fake-refresh', 'expires_at' => now()->addHour()->timestamp,
    ])));
    $state = (object) ['folders' => [], 'uploads' => [], 'nextId' => 0, 'sharedKey' => null, 'duplicateKey' => null, 'listFails' => false];
    Http::fake([
        'https://www.googleapis.com/upload/drive/v3/files*' => function (ClientRequest $request) use ($state) {
            preg_match('/\r\n\r\n(\{[^\r\n]+\})\r\n/', $request->body(), $match);
            $metadata = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
            $state->uploads[$metadata['id']] = $metadata;

            return Http::response(['id' => $metadata['id']]);
        },
        'https://www.googleapis.com/drive/v3/*' => function (ClientRequest $request) use ($state) {
            $path = basename(parse_url($request->url(), PHP_URL_PATH));
            if ($path === 'generateIds') {
                return Http::response(['ids' => ['remote_'.++$state->nextId]]);
            }
            if ($path === 'files' && $request->method() === 'GET') {
                if ($state->listFails) {
                    return Http::response([], 503);
                }
                $query = $request['q'];
                preg_match("/^'([^']+)' in parents/", $query, $parent);
                if (str_contains($query, 'appProperties')) {
                    preg_match("/value='([^']+)'/", $query, $key);
                    if ($state->duplicateKey === $key[1]) {
                        return Http::response(['files' => [['id' => 'duplicate_a'], ['id' => 'duplicate_b']]]);
                    }
                    $matches = array_values(array_filter($state->folders, fn (array $folder): bool => $folder['parents'] === [$parent[1]] && $folder['appProperties']['archive_key'] === $key[1]));
                } else {
                    preg_match("/and name = '(.*)'$/s", $query, $name);
                    $filename = str_replace(["\\'", '\\\\'], ["'", '\\'], $name[1]);
                    $matches = array_values(array_filter($state->uploads, fn (array $file): bool => $file['parents'] === [$parent[1]] && $file['name'] === $filename));
                }

                return Http::response(['files' => $matches]);
            }
            if ($path === 'files' && $request->method() === 'POST') {
                $folder = [...$request->data(), 'id' => 'folder_'.(count($state->folders) + 1)];
                $state->folders[$folder['id']] = $folder;

                return Http::response(['id' => $folder['id']]);
            }
            if ($request->method() === 'PATCH' && isset($state->folders[$path])) {
                $state->folders[$path]['name'] = $request['name'];

                return Http::response(['id' => $path]);
            }
            if ($path === 'root123' || isset($state->folders[$path]) || isset($state->uploads[$path])) {
                $folder = $state->folders[$path] ?? null;

                return Http::response([
                    'id' => $path, 'shared' => $folder !== null && $folder['appProperties']['archive_key'] === $state->sharedKey,
                    'trashed' => false, 'mimeType' => isset($state->uploads[$path]) ? 'application/pdf' : 'application/vnd.google-apps.folder',
                    'owners' => [['permissionId' => 'account123']],
                ]);
            }
            throw new RuntimeException('Unexpected fake Drive request.');
        },
    ]);

    return $state;
}

function archiveFolderUpload(Siswa|Pegawai $owner, User $actor, string $title = 'Kartu Keluarga'): Dokumen
{
    return app(DokumenStorage::class)->store(UploadedFile::fake()->createWithContent('asal.pdf', "%PDF-1.4\n%%EOF"), [
        'judul' => $title, 'kategori' => 'identitas', 'owner_type' => $owner instanceof Siswa ? 'siswa' : 'pegawai', 'owner_id' => $owner->id,
    ], $actor);
}

it('uploads from the student tab into the numbered student folder with a readable filename', function () {
    $drive = archiveFolderDrive();
    $student = Siswa::factory()->create(['nama' => 'Zeinal Abidin', 'nipd' => '2965/1287/0666']);
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($actor)->postJson(route('siswa.dokumen.store', $student), [
        'jenis_dokumen' => 'kartu_keluarga', 'file' => UploadedFile::fake()->createWithContent('asal.pdf', "%PDF-1.4\n%%EOF"),
    ])->assertSuccessful();

    expect(array_column($drive->folders, 'name'))->toBe(['Siswa', '2965-1287-0666_Zeinal Abidin']);
    expect($drive->folders['folder_1']['parents'])->toBe(['root123']);
    expect($drive->folders['folder_2']['parents'])->toBe(['folder_1']);
    expect($drive->uploads['remote_1']['parents'])->toBe(['folder_2']);
    expect($drive->uploads['remote_1']['name'])->toBe('Kartu Keluarga_Zeinal Abidin.pdf');
    expect(Dokumen::sole()->original_name)->toBe('asal.pdf');
    expect(Dokumen::sole()->status)->toBe('ready');
});

it('uploads employee documents through the archive into their own NUPTK folder', function () {
    $drive = archiveFolderDrive();
    $employee = Pegawai::factory()->create(['name' => 'Mohammad Abdullah', 'nuptk' => '00112233']);
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);

    $this->actingAs($actor)->post(route('dokumen.store'), [
        'judul' => 'Ijazah', 'kategori' => 'ijazah', 'owner_type' => 'pegawai', 'owner_id' => $employee->id,
        'file' => UploadedFile::fake()->createWithContent('asal.pdf', "%PDF-1.4\n%%EOF"),
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(array_column($drive->folders, 'name'))->toBe(['Pegawai', '00112233_Mohammad Abdullah']);
    expect($drive->uploads['remote_1']['name'])->toBe('Ijazah_Mohammad Abdullah.pdf');
    expect($drive->uploads['remote_1']['parents'])->toBe(['folder_2']);
});

it('reuses folder IDs after a name and identity correction and preserves existing files', function () {
    $drive = archiveFolderDrive();
    $student = Siswa::factory()->create(['nama' => 'Nama Lama', 'nipd' => '001']);
    $actor = User::factory()->create();
    $first = archiveFolderUpload($student, $actor);
    $student->update(['nama' => 'Nama Baru', 'nipd' => '002']);

    $second = archiveFolderUpload($student, $actor);

    expect($drive->folders)->toHaveCount(2);
    expect($drive->folders['folder_2']['name'])->toBe('002_Nama Baru');
    expect($drive->uploads[$first->storage_file_id]['parents'])->toBe($drive->uploads[$second->storage_file_id]['parents']);
    expect($first->fresh()->storage_file_id)->toBe($first->storage_file_id);
    expect($drive->uploads[$first->storage_file_id]['name'])->toBe('Kartu Keluarga_Nama Lama.pdf');
    expect($drive->uploads[$second->storage_file_id]['name'])->toBe('Kartu Keluarga_Nama Baru.pdf');
});

it('adds a dated unique suffix to repeated document names without overwriting', function () {
    $this->travelTo(now()->setDate(2026, 12, 5)->setTime(9, 0));
    $drive = archiveFolderDrive();
    $student = Siswa::factory()->create(['nama' => "O'Reilly", 'nipd' => '001']);
    $actor = User::factory()->create();
    archiveFolderUpload($student, $actor);

    archiveFolderUpload($student, $actor);

    expect($drive->uploads)->toHaveCount(2);
    expect($drive->folders)->toHaveCount(2);
    expect($drive->uploads['remote_1']['name'])->toBe("Kartu Keluarga_O'Reilly.pdf");
    expect($drive->uploads['remote_2']['name'])->toMatch("/^Kartu Keluarga_O'Reilly_20261205-090000_[a-f0-9]{10}\.pdf$/");
});

it('uses stable fallback identifiers when an owner number is empty', function (string $type) {
    $drive = archiveFolderDrive();
    $owner = $type === 'siswa' ? Siswa::factory()->create(['nama' => 'Uji', 'nipd' => '']) : Pegawai::factory()->create(['name' => 'Uji', 'nuptk' => null]);

    archiveFolderUpload($owner, User::factory()->create());

    expect($drive->folders['folder_2']['name'])->toBe(strtoupper($type).'-'.$owner->id.'_Uji');
})->with(['siswa', 'pegawai']);

it('keeps different owners separate even when their names are identical', function () {
    $drive = archiveFolderDrive();
    $actor = User::factory()->create();
    $first = Pegawai::factory()->create(['name' => 'Nama Sama', 'nuptk' => null]);
    $second = Pegawai::factory()->create(['name' => 'Nama Sama', 'nuptk' => null]);

    archiveFolderUpload($first, $actor);
    archiveFolderUpload($second, $actor);

    expect($drive->folders)->toHaveCount(3);
    expect($drive->uploads['remote_1']['parents'])->not->toBe($drive->uploads['remote_2']['parents']);
});

it('refuses shared folders duplicate folder markers or Drive listing failures before uploading', function (string $case) {
    $drive = archiveFolderDrive();
    $student = Siswa::factory()->create();
    $actor = User::factory()->create();
    match ($case) {
        'shared' => $drive->sharedKey = 'siswa:'.$student->id,
        'duplicate' => $drive->duplicateKey = 'siswa:'.$student->id,
        'unavailable' => $drive->listFails = true,
    };

    expect(fn () => archiveFolderUpload($student, $actor))->toThrow(RuntimeException::class);

    expect($drive->uploads)->toBeEmpty();
    expect(Dokumen::sole()->status)->toBe('failed');
})->with(['shared', 'duplicate', 'unavailable']);

it('does not create a second folder while an owner upload lock is held', function () {
    $drive = archiveFolderDrive();
    $student = Siswa::factory()->create();
    $actor = User::factory()->create();
    archiveFolderUpload($student, $actor);
    $lock = Cache::lock('documents-owner-upload-'.hash('sha256', 'folder_1:'.$student->id), 300);
    $lock->get();

    try {
        expect(fn () => archiveFolderUpload($student, $actor))->toThrow(Illuminate\Contracts\Cache\LockTimeoutException::class);
    } finally {
        $lock->release();
    }

    expect($drive->folders)->toHaveCount(2);
    expect($drive->uploads)->toHaveCount(1);
});

it('rejects an invalid owner type before contacting Drive', function () {
    archiveFolderDrive();

    expect(fn () => app(GoogleDriveClient::class)->uploadForOwner('file123', 'test.pdf', 'application/pdf', 'test', 'forged', 1, 'folder'))->toThrow(RuntimeException::class);

    Http::assertNothingSent();
});
