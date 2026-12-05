<?php

use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\DokumenStorage;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    Http::preventStrayRequests();
    config(['services.google_drive' => [
        'client_id' => 'employee-test-client', 'client_secret' => 'employee-test-secret', 'account_email' => 'school@example.com',
    ]]);
});

/** @return array{User, Pegawai} */
function employeeDocumentsFixture(): array
{
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    test()->actingAs($actor);

    return [$actor, Pegawai::factory()->create(['name' => 'Pegawai Uji', 'nuptk' => '00112233', 'email' => 'employee@example.com'])];
}

function employeeDocumentsGoogle(): void
{
    Storage::fake('document_credentials');
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'employee-test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'account123', 'folder_id' => 'root123', 'access_token' => 'fake-access',
        'refresh_token' => 'fake-refresh', 'expires_at' => now()->addHour()->timestamp,
    ])));
    Http::fake([
        'https://www.googleapis.com/drive/v3/files?*' => Http::response(['files' => []]),
        'https://www.googleapis.com/drive/v3/files' => fn (ClientRequest $request) => Http::response(['id' => $request['appProperties']['archive_key'] === 'pegawai' ? 'group123' : 'owner123']),
        'https://www.googleapis.com/drive/v3/files/generateIds*' => Http::response(['ids' => ['employee_file']]),
        'https://www.googleapis.com/drive/v3/files/*' => function (ClientRequest $request) {
            $id = basename(parse_url($request->url(), PHP_URL_PATH));

            return Http::response(['id' => $id, 'shared' => false, 'trashed' => false,
                'mimeType' => $id === 'employee_file' ? 'application/pdf' : 'application/vnd.google-apps.folder',
                'owners' => [['permissionId' => 'account123']],
            ]);
        },
        'https://www.googleapis.com/upload/drive/v3/files*' => Http::response(['id' => 'employee_file']),
    ]);
}

it('lists only the selected employees documents and paginates within that owner', function () {
    [$actor, $employee] = employeeDocumentsFixture();
    Dokumen::factory()->count(11)->create(['siswa_id' => null, 'pegawai_id' => $employee->id, 'uploaded_by' => $actor->id, 'judul' => 'Ijazah <script>uji</script>']);
    Dokumen::factory()->create(['judul' => 'Dokumen siswa lain']);
    Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => Pegawai::factory()->create()->id, 'judul' => 'Pegawai lain']);

    $response = $this->getJson(route('pegawai.dokumen.index', $employee))->assertSuccessful()->assertHeader('Cache-Control', 'no-store, private');

    expect($response->json('html'))->toContain('Ijazah &lt;script&gt;uji&lt;/script&gt;', '11 dokumen aktif', 'NUPTK 00112233')
        ->not->toContain('Dokumen siswa lain', 'Pegawai lain', '<script>uji</script>');
    expect($employee->documents()->count())->toBe(11);
    Http::assertNothingSent();
});

it('uploads a named employee document with the owner fixed by the route and a private Drive folder', function (string $kind, string $title, string $category) {
    [$actor, $employee] = employeeDocumentsFixture();
    employeeDocumentsGoogle();

    $this->postJson(route('pegawai.dokumen.store', $employee), [
        'jenis_dokumen' => $kind, 'judul_lainnya' => $kind === 'lainnya' ? $title : null,
        'file' => UploadedFile::fake()->createWithContent('asal.pdf', "%PDF-1.4\n%%EOF\n"),
    ])->assertSuccessful()->assertJsonPath('message', 'Dokumen berhasil diunggah.');

    $this->assertDatabaseHas('dokumens', ['pegawai_id' => $employee->id, 'siswa_id' => null, 'uploaded_by' => $actor->id,
        'judul' => $title, 'kategori' => $category, 'status' => 'ready']);
    expect($employee->fresh()->email)->toBe('employee@example.com');
    Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'POST' && $request->url() === 'https://www.googleapis.com/drive/v3/files'
        && $request['name'] === '00112233_Pegawai Uji' && $request['parents'] === ['group123']);
    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/upload/drive/')
        && str_contains($request->body(), '"parents":["owner123"]') && str_contains($request->body(), $title.'_Pegawai Uji.pdf'));
})->with([
    ['ijazah', 'Ijazah', 'ijazah'], ['sertifikat_pendidik', 'Sertifikat Pendidik', 'sertifikat'], ['lainnya', 'Surat Rekomendasi', 'lainnya'],
]);

it('rejects invalid names forged ownership and non-document uploads without contacting Drive', function () {
    [, $employee] = employeeDocumentsFixture();
    foreach ([
        [['jenis_dokumen' => 'tidak-ada'], 'jenis_dokumen'],
        [['jenis_dokumen' => 'lainnya', 'judul_lainnya' => ''], 'judul_lainnya'],
        [['jenis_dokumen' => 'lainnya', 'judul_lainnya' => str_repeat('a', 151)], 'judul_lainnya'],
        [['owner_id' => 999], 'owner_id'], [['pegawai_id' => 999], 'pegawai_id'], [['siswa_id' => 999], 'siswa_id'],
        [['storage_file_id' => 'forged'], 'storage_file_id'],
    ] as [$changes, $error]) {
        $this->postJson(route('pegawai.dokumen.store', $employee), [...[
            'jenis_dokumen' => 'ijazah', 'file' => UploadedFile::fake()->createWithContent('valid.pdf', "%PDF-1.4\n%%EOF\n"),
        ], ...$changes])->assertUnprocessable()->assertJsonValidationErrors($error);
    }
    $this->postJson(route('pegawai.dokumen.store', $employee), [
        'jenis_dokumen' => 'ijazah', 'file' => UploadedFile::fake()->createWithContent('script.jpg', '<?php echo 1;'),
    ])->assertUnprocessable()->assertJsonValidationErrors('file');

    $this->assertDatabaseCount('dokumens', 0);
    Http::assertNothingSent();
});

it('renames soft deletes and restores only the document without saving the employee profile', function () {
    [$actor, $employee] = employeeDocumentsFixture();
    $document = Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $employee->id]);
    $parameters = ['pegawai' => $employee, 'document' => $document];
    $storageId = $document->storage_file_id;

    $this->putJson(route('pegawai.dokumen.update', $parameters), ['jenis_dokumen' => 'lainnya', 'judul_lainnya' => 'Surat <script>uji</script>'])->assertSuccessful();
    expect($document->fresh()->judul)->toBe('Surat <script>uji</script>');
    $this->deleteJson(route('pegawai.dokumen.destroy', $parameters))->assertSuccessful();
    $this->assertSoftDeleted($document);
    expect($document->fresh()->deleted_by)->toBe($actor->id);
    $this->get(route('pegawai.dokumen.preview', $parameters))->assertNotFound();
    $this->postJson(route('pegawai.dokumen.restore', $parameters))->assertSuccessful();
    expect($document->fresh()->trashed())->toBeFalse();
    expect($document->fresh()->storage_file_id)->toBe($storageId);
    expect($employee->fresh()->only(['name', 'nuptk', 'email']))->toBe(['name' => 'Pegawai Uji', 'nuptk' => '00112233', 'email' => 'employee@example.com']);
    $this->get(route('pegawai.dokumen.preview', $parameters))->assertRedirect(route('dokumen.preview', $document));
    $this->get(route('pegawai.dokumen.download', $parameters))->assertRedirect(route('dokumen.download', $document));
    Http::assertNothingSent();
});

it('rejects another employees or students document on every nested action', function () {
    [, $employee] = employeeDocumentsFixture();
    foreach ([
        Dokumen::factory()->create(),
        Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => Pegawai::factory()->create()->id]),
    ] as $document) {
        $parameters = ['pegawai' => $employee, 'document' => $document];
        $this->putJson(route('pegawai.dokumen.update', $parameters), ['jenis_dokumen' => 'ijazah'])->assertNotFound();
        $this->deleteJson(route('pegawai.dokumen.destroy', $parameters))->assertNotFound();
        $this->get(route('pegawai.dokumen.preview', $parameters))->assertNotFound();
        $this->get(route('pegawai.dokumen.download', $parameters))->assertNotFound();
        $this->postJson(route('pegawai.dokumen.recover', $parameters))->assertNotFound();
        $document->delete();
        $this->postJson(route('pegawai.dokumen.restore', $parameters))->assertNotFound();
    }
    Http::assertNothingSent();
});

it('denies all employee document operations to accounts without document permission', function (string $role) {
    [, $employee] = employeeDocumentsFixture();
    $document = Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $employee->id]);
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
    $parameters = ['pegawai' => $employee, 'document' => $document];

    $this->getJson(route('pegawai.dokumen.index', $employee))->assertForbidden();
    $this->postJson(route('pegawai.dokumen.store', $employee), [])->assertForbidden();
    $this->putJson(route('pegawai.dokumen.update', $parameters), [])->assertForbidden();
    $this->deleteJson(route('pegawai.dokumen.destroy', $parameters))->assertForbidden();
    $this->postJson(route('pegawai.dokumen.restore', $parameters))->assertForbidden();
    $this->postJson(route('pegawai.dokumen.recover', $parameters))->assertForbidden();
    $this->get(route('pegawai.dokumen.preview', $parameters))->assertForbidden();
    $this->get(route('pegawai.dokumen.download', $parameters))->assertForbidden();
    Http::assertNothingSent();
})->with(['guru', 'bendahara', 'siswa']);

it('allows TU operators administrators and principals to manage employee documents', function (string $role) {
    [, $employee] = employeeDocumentsFixture();
    $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
    $document = Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $employee->id]);
    $parameters = ['pegawai' => $employee, 'document' => $document];

    $this->getJson(route('pegawai.dokumen.index', $employee))->assertSuccessful();
    $this->putJson(route('pegawai.dokumen.update', $parameters), ['jenis_dokumen' => 'ijazah'])->assertSuccessful();
    $this->get(route('pegawai.dokumen.preview', $parameters))->assertRedirect(route('dokumen.preview', $document));
    $this->deleteJson(route('pegawai.dokumen.destroy', $parameters))->assertSuccessful();
    $this->postJson(route('pegawai.dokumen.restore', $parameters))->assertSuccessful();
    employeeDocumentsGoogle();
    $this->postJson(route('pegawai.dokumen.store', $employee), [
        'jenis_dokumen' => 'ijazah', 'file' => UploadedFile::fake()->createWithContent('uji.pdf', "%PDF-1.4\n%%EOF\n"),
    ])->assertSuccessful();
})->with(['admin', 'operator', 'kepala', 'staff']);

it('allows an employee to manage only documents of the linked employee record', function (string $role) {
    [, $employee] = employeeDocumentsFixture();
    $actor = User::factory()->create(['pegawai_id' => $employee->id, 'role' => $role, 'is_active' => true]);
    $this->actingAs($actor);
    $other = Pegawai::factory()->create();
    $own = Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $employee->id]);
    $foreign = Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $other->id]);

    $this->getJson(route('pegawai.dokumen.index', $employee))->assertSuccessful();
    $this->getJson(route('pegawai.dokumen.index', $other))->assertForbidden();
    $this->postJson(route('pegawai.dokumen.store', $other), [])->assertForbidden();
    $this->putJson(route('pegawai.dokumen.update', ['pegawai' => $employee, 'document' => $own]), ['jenis_dokumen' => 'ijazah'])->assertSuccessful();
    $this->get(route('pegawai.dokumen.preview', ['pegawai' => $other, 'document' => $foreign]))->assertForbidden();
    $this->get(route('dokumen.preview', $foreign))->assertForbidden();
    $this->get(route('dokumen.download', $foreign))->assertForbidden();
    $this->get(route('dokumen.index'))->assertForbidden();
    $this->get(route('siswa.dokumen.index', Dokumen::factory()->create()->siswa))->assertForbidden();
    $this->mock(DokumenStorage::class)->shouldReceive('download')->once()->withArgs(fn (Dokumen $file): bool => $file->is($own))->andReturn("%PDF-1.4\n%%EOF\n");
    $this->get(route('dokumen.preview', $own))->assertSuccessful()->assertHeader('Content-Type', 'application/pdf');
    Http::assertNothingSent();
})->with(['guru', 'bendahara']);

it('rejects inactive managers and inactive owners before accessing documents', function (string $role) {
    [, $employee] = employeeDocumentsFixture();
    $this->actingAs(User::factory()->create(['pegawai_id' => $employee->id, 'role' => $role, 'is_active' => false]));

    $this->getJson(route('pegawai.dokumen.index', $employee))->assertForbidden();
    $this->assertGuest();
    $this->postJson(route('pegawai.dokumen.store', $employee), [])->assertUnauthorized();

    Http::assertNothingSent();
})->with(['admin', 'operator', 'kepala', 'staff', 'guru']);

it('verifies interrupted uploads before making them available again', function () {
    [, $employee] = employeeDocumentsFixture();
    $document = Dokumen::factory()->create(['siswa_id' => null, 'pegawai_id' => $employee->id, 'status' => 'failed']);
    $this->mock(DokumenStorage::class)->shouldReceive('recover')->once()->withArgs(fn (Dokumen $item): bool => $item->is($document))
        ->andReturnUsing(fn (Dokumen $item) => $item->forceFill(['status' => 'ready'])->save());

    $this->postJson(route('pegawai.dokumen.recover', ['pegawai' => $employee, 'document' => $document]))->assertSuccessful();

    expect($document->fresh()->status)->toBe('ready');
    Http::assertNothingSent();
});

it('redirects guests before accessing employee documents', function () {
    $employee = Pegawai::factory()->create();

    $this->get(route('pegawai.dokumen.index', $employee))->assertRedirect(route('login'));
    $this->post(route('pegawai.dokumen.store', $employee), [])->assertRedirect(route('login'));

    Http::assertNothingSent();
});
