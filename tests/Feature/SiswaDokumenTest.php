<?php

use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Http::preventStrayRequests();
    config(['services.google_drive' => [
        'client_id' => 'student-test-client', 'client_secret' => 'student-test-secret', 'account_email' => 'school@example.com',
    ]]);
    config(['filesystems.disks.document_credentials.root' => storage_path('framework/testing/student-documents-'.Str::uuid())]);
});

/** @return array{User, Siswa} */
function studentDocumentFixture(): array
{
    test()->artisan('migrate', ['--path' => [
        'database/migrations/0001_01_01_000000_create_users_table.php',
        'database/migrations/2024_05_04_110145_create_siswas_table.php',
        'database/migrations/2024_05_04_110159_create_pegawais_table.php',
        'database/migrations/2026_11_29_085159_create_dokumens_table.php',
    ], '--no-interaction' => true])->assertExitCode(0);
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => 1]);
    test()->actingAs($actor);

    return [$actor, Siswa::factory()->create(['nama' => 'Siswa Uji', 'nipd' => '0012345'])];
}

function studentDocumentGoogle(): void
{
    Storage::fake('document_credentials');
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'student-test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'owner123', 'folder_id' => 'folder123',
        'access_token' => 'test-access', 'refresh_token' => 'test-refresh', 'expires_at' => now()->addHour()->timestamp,
    ])));
    Http::fake([
        'https://www.googleapis.com/drive/v3/files?*' => Http::response(['files' => []]),
        'https://www.googleapis.com/drive/v3/files' => Http::response(['id' => 'owner_folder']),
        'https://www.googleapis.com/drive/v3/files/owner_folder*' => Http::response([
            'id' => 'owner_folder', 'shared' => false, 'trashed' => false,
            'mimeType' => 'application/vnd.google-apps.folder', 'owners' => [['permissionId' => 'owner123']],
        ]),
        'https://www.googleapis.com/drive/v3/files/generateIds*' => Http::response(['ids' => ['student_file']]),
        'https://www.googleapis.com/drive/v3/files/folder123*' => Http::response([
            'id' => 'folder123', 'shared' => false, 'trashed' => false, 'mimeType' => 'application/vnd.google-apps.folder',
            'owners' => [['permissionId' => 'owner123']],
        ]),
        'https://www.googleapis.com/upload/drive/v3/files*' => Http::response(['id' => 'student_file']),
        'https://www.googleapis.com/drive/v3/files/student_file*' => Http::response([
            'id' => 'student_file', 'shared' => false, 'trashed' => false,
            'owners' => [['permissionId' => 'owner123']],
        ]),
    ]);
}

it('shows an enabled document tab on edit and a disabled tab on create with separate profile form ownership', function () {
    [, $student] = studentDocumentFixture();
    $response = $this->get(route('siswa.edit', $student))->assertOk()
        ->assertSee('student-documents-tab', false)->assertSee(route('siswa.dokumen.index', $student), false);
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    expect($xpath->query('//*[@id="student-documents-tab"][@disabled]')->length)->toBe(0);
    expect($xpath->query('//*[@data-student-documents]/ancestor::form')->length)->toBe(0);
    expect($xpath->query('//form[@id="siswaForm"]')->length)->toBe(1);
    expect($xpath->query('//*[@data-student-profile-layout]//input[not(@type="hidden") and not(@form="siswaForm")]')->length)->toBe(0);
    expect($xpath->query('//*[@data-student-profile-layout]//select[not(@form="siswaForm")]')->length)->toBe(0);
    expect($xpath->query('//*[@data-student-profile-layout]//textarea[not(@form="siswaForm")]')->length)->toBe(0);
    $create = $this->get(route('siswa.create'))->assertOk()->assertSee('simpan data siswa terlebih dahulu');
    @$document->loadHTML($create->getContent());
    expect((new DOMXPath($document))->query('//*[@id="student-documents-tab"][@disabled]')->length)->toBe(1);
    Http::assertNothingSent();
});

it('keeps the document tab hidden from operators while leaving the student form available', function () {
    [, $student] = studentDocumentFixture();
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]))
        ->get(route('siswa.edit', $student))->assertOk()->assertDontSee('student-documents-tab', false);
    Http::assertNothingSent();
});

it('lists only this students files with safe text pagination and no employee documents', function () {
    [$actor, $student] = studentDocumentFixture();
    Dokumen::factory()->count(11)->create(['siswa_id' => $student->id, 'uploaded_by' => $actor->id, 'judul' => 'Arsip <script>buruk</script>']);
    Dokumen::factory()->create(['judul' => 'Rahasia siswa lain']);
    Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => Pegawai::factory()->create()->id, 'judul' => 'Rahasia pegawai']);
    $response = $this->getJson(route('siswa.dokumen.index', $student))->assertOk();
    $html = $response->json('html');
    expect($html)->toContain('Arsip &lt;script&gt;buruk&lt;/script&gt;')->not->toContain('<script>buruk</script>')
        ->not->toContain('Rahasia siswa lain')->not->toContain('Rahasia pegawai')
        ->toContain(route('siswa.dokumen.index', $student).'?')->toContain('Lainnya');
    expect($student->documents()->count())->toBe(11);
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    expect((new DOMXPath($dom))->query('//table/tbody/tr')->length)->toBe(10);
    Http::assertNothingSent();
});

it('uploads the selected document name or a custom name with ownership fixed by the route', function (string $type, string $title, string $category) {
    [$actor, $student] = studentDocumentFixture();
    studentDocumentGoogle();
    $this->postJson(route('siswa.dokumen.store', $student), [
        'jenis_dokumen' => $type, 'judul_lainnya' => $type === 'lainnya' ? $title : null,
        'file' => UploadedFile::fake()->createWithContent('berkas.pdf', "%PDF-1.4\n%%EOF\n"),
    ])->assertOk()->assertJsonPath('message', 'Dokumen berhasil diunggah.');
    $this->assertDatabaseHas('dokumens', ['siswa_id' => $student->id, 'pegawai_id' => null, 'uploaded_by' => $actor->id,
        'judul' => $title, 'kategori' => $category, 'status' => 'ready']);
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/upload/drive/'));
    Storage::disk('document_credentials')->assertExists('google-drive.enc');
})->with([
    ['kartu_keluarga', 'Kartu Keluarga', 'identitas'],
    ['lainnya', 'Surat Keterangan Pindah', 'lainnya'],
]);

it('validates the name dropdown custom title and rejects client supplied ownership', function () {
    [, $student] = studentDocumentFixture();
    foreach ([
        [['jenis_dokumen' => 'tidak-ada'], 'jenis_dokumen'],
        [['jenis_dokumen' => 'lainnya', 'judul_lainnya' => ''], 'judul_lainnya'],
        [['jenis_dokumen' => 'lainnya', 'judul_lainnya' => str_repeat('a', 151)], 'judul_lainnya'],
        [['jenis_dokumen' => 'kartu_keluarga', 'owner_id' => 999], 'owner_id'],
    ] as [$changes, $field]) {
        $this->postJson(route('siswa.dokumen.store', $student), [
            'file' => UploadedFile::fake()->createWithContent('berkas.pdf', "%PDF-1.4\n%%EOF\n"), ...$changes,
        ])->assertUnprocessable()->assertJsonValidationErrors($field);
    }
    $this->assertDatabaseCount('dokumens', 0);
    Http::assertNothingSent();
});

it('updates a name without changing the stored file or person and safely renders custom names', function () {
    [$actor, $student] = studentDocumentFixture();
    $document = Dokumen::factory()->create(['siswa_id' => $student->id]);
    $this->putJson(route('siswa.dokumen.update', ['siswa' => $student, 'document' => $document]), [
        'jenis_dokumen' => 'ijazah_smp',
    ])->assertOk()->assertJsonPath('message', 'Nama dokumen berhasil diperbarui.');
    $this->assertDatabaseHas('dokumens', ['id' => $document->id, 'siswa_id' => $student->id, 'judul' => 'Ijazah SMP / MTs',
        'storage_file_id' => $document->storage_file_id, 'sha256' => $document->sha256, 'uploaded_by' => $document->uploaded_by]);
    $response = $this->putJson(route('siswa.dokumen.update', ['siswa' => $student, 'document' => $document]), [
        'jenis_dokumen' => 'lainnya', 'judul_lainnya' => 'Surat <script>buruk</script>',
    ])->assertOk();
    expect($response->json('html'))->toContain('Surat &lt;script&gt;buruk&lt;/script&gt;')->not->toContain('<script>buruk</script>');
    Http::assertNothingSent();
});

it('soft deletes and restores a student document without deleting the remote file', function () {
    [$actor, $student] = studentDocumentFixture();
    $document = Dokumen::factory()->create(['siswa_id' => $student->id]);
    $parameters = ['siswa' => $student, 'document' => $document];
    $this->deleteJson(route('siswa.dokumen.destroy', $parameters))->assertOk();
    $this->assertSoftDeleted($document);
    expect($document->fresh()->deleted_by)->toBe($actor->id);
    $this->getJson(route('siswa.dokumen.index', ['siswa' => $student, 'trash' => 1]))->assertOk();
    $this->get(route('siswa.dokumen.download', $parameters))->assertNotFound();
    $this->postJson(route('siswa.dokumen.restore', $parameters))->assertOk();
    expect($document->fresh()->trashed())->toBeFalse()->and($document->fresh()->deleted_by)->toBeNull();
    $this->get(route('siswa.dokumen.download', $parameters))->assertRedirect(route('dokumen.download', $document));
    Http::assertNothingSent();
});

it('rejects document ids from another student or an employee on every nested action', function () {
    [, $student] = studentDocumentFixture();
    foreach ([
        Dokumen::factory()->create(),
        Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => Pegawai::factory()->create()->id]),
    ] as $document) {
        $parameters = ['siswa' => $student, 'document' => $document];
        $this->putJson(route('siswa.dokumen.update', $parameters), ['jenis_dokumen' => 'kip'])->assertNotFound();
        $this->deleteJson(route('siswa.dokumen.destroy', $parameters))->assertNotFound();
        $this->get(route('siswa.dokumen.download', $parameters))->assertNotFound();
        $this->postJson(route('siswa.dokumen.recover', $parameters))->assertNotFound();
        $document->delete();
        $this->postJson(route('siswa.dokumen.restore', $parameters))->assertNotFound();
    }
    Http::assertNothingSent();
});

it('denies every nested operation to roles without document permission', function () {
    [, $student] = studentDocumentFixture();
    $document = Dokumen::factory()->create(['siswa_id' => $student->id]);
    foreach (['kepala', 'operator', 'guru', 'staff', 'siswa', 'bendahara'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => 1]));
        $this->getJson(route('siswa.dokumen.index', $student))->assertForbidden();
        $this->postJson(route('siswa.dokumen.store', $student), [])->assertForbidden();
        $parameters = ['siswa' => $student, 'document' => $document];
        $this->putJson(route('siswa.dokumen.update', $parameters), [])->assertForbidden();
        $this->deleteJson(route('siswa.dokumen.destroy', $parameters))->assertForbidden();
        $this->postJson(route('siswa.dokumen.restore', $parameters))->assertForbidden();
        $this->postJson(route('siswa.dokumen.recover', $parameters))->assertForbidden();
        $this->get(route('siswa.dokumen.download', $parameters))->assertForbidden();
    }
    Http::assertNothingSent();
});
