<?php

use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DokumenStorage;
use Illuminate\Http\Client\Request as ClientRequest;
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
        'client_id' => 'deletion-test-client', 'client_secret' => 'deletion-test-secret', 'account_email' => 'school@example.com',
    ]]);
    Storage::fake('document_credentials');
    Storage::disk('document_credentials')->put('google-drive.enc', Crypt::encryptString(json_encode([
        'client_hash' => hash('sha256', 'deletion-test-client'), 'account_email' => 'school@example.com',
        'account_id' => 'account123', 'folder_id' => 'root123', 'access_token' => 'fake-access',
        'refresh_token' => 'fake-refresh', 'expires_at' => now()->addHour()->timestamp,
    ])));
});

/** @return array{User, Siswa|Pegawai, Dokumen, string} */
function permanentDeletionFixture(string $context = 'archive', bool $trash = true): array
{
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $owner = $context === 'employee' ? Pegawai::factory()->create(['email' => fake()->unique()->safeEmail()]) : Siswa::factory()->create();
    $document = Dokumen::factory()->create([
        'uploaded_by' => $actor->id, 'siswa_id' => $owner instanceof Siswa ? $owner->id : null,
        'pegawai_id' => $owner instanceof Pegawai ? $owner->id : null,
        'storage_file_id' => 'document123', 'deleted_at' => $trash ? now() : null,
    ]);
    $url = match ($context) {
        'student' => route('siswa.dokumen.force-delete', [$owner, $document]),
        'employee' => route('pegawai.dokumen.force-delete', [$owner, $document]),
        default => route('dokumen.force-delete', $document),
    };

    return [$actor, $owner, $document, $url];
}

/** @param array<string, mixed> $metadata */
function permanentDeletionDrive(Dokumen $document, int $status = 204, array $metadata = [], bool $disconnect = false): void
{
    Http::fake(function (ClientRequest $request) use ($document, $status, $metadata, $disconnect) {
        $id = basename(parse_url($request->url(), PHP_URL_PATH));
        if ($request->method() === 'DELETE') {
            expect($id)->toBe('document123');
            expect(Dokumen::withTrashed()->find($document->id)?->trashed())->toBeTrue();

            return $disconnect ? Http::failedConnection() : Http::response(null, $status);
        }
        expect($request->method())->toBe('GET');
        expect($id)->toBeIn(['root123', 'document123']);

        return Http::response([
            'id' => $id, 'shared' => false, 'trashed' => false,
            'mimeType' => $id === 'root123' ? 'application/vnd.google-apps.folder' : 'application/pdf',
            'owners' => [['permissionId' => 'account123']],
            ...($id === 'document123' ? $metadata : []),
        ]);
    });
}

it('removes only the trashed file and record after Drive confirms deletion', function (string $context) {
    [$actor, $owner, $document, $url] = permanentDeletionFixture($context);
    $other = Dokumen::factory()->create(['uploaded_by' => $actor->id]);
    permanentDeletionDrive($document);

    $response = $this->actingAs($actor)->deleteJson($url, ['confirm_permanent' => '1']);

    if ($context === 'archive') {
        $response->assertRedirect(route('dokumen.index', ['trash' => 1]))->assertSessionHas('success');
    } else {
        $response->assertOk()->assertJsonPath('available', true)->assertJsonStructure(['html', 'message']);
        expect($response->json('html'))->toContain('Sampah')->not->toContain($document->public_id);
    }
    expect(Dokumen::withTrashed()->find($document->id))->toBeNull();
    expect($other->fresh())->not->toBeNull();
    Http::assertSentCount(3);
    Http::assertSent(fn (ClientRequest $request) => $request->method() === 'DELETE' && $request->url() === 'https://www.googleapis.com/drive/v3/files/document123');
})->with(['archive', 'student', 'employee']);

it('rejects active documents before contacting Drive', function (string $context) {
    [$actor, $owner, $document, $url] = permanentDeletionFixture($context, trash: false);

    $this->actingAs($actor)->deleteJson($url, ['confirm_permanent' => 1])->assertForbidden();

    expect($document->fresh())->not->toBeNull();
    Http::assertNothingSent();
})->with(['archive', 'student', 'employee']);

it('requires explicit confirmation before permanent deletion', function () {
    [$actor, $owner, $document, $url] = permanentDeletionFixture();

    $this->actingAs($actor)->deleteJson($url)->assertUnprocessable()->assertJsonValidationErrors('confirm_permanent');

    expect($document->fresh()->trashed())->toBeTrue();
    Http::assertNothingSent();
});

it('keeps the trash record when Drive cannot confirm deletion', function (int $status, bool $disconnect) {
    [$actor, $owner, $document, $url] = permanentDeletionFixture('student');
    permanentDeletionDrive($document, $status, disconnect: $disconnect);

    $this->actingAs($actor)->deleteJson($url, ['confirm_permanent' => 1])->assertStatus(503);
    expect($document->fresh()->trashed())->toBeTrue();
})->with(['server failure' => [503, false], 'not found' => [404, false], 'accepted is incomplete' => [202, false], 'network interrupted' => [204, true]]);

it('refuses folders and unsafe files before issuing DELETE', function (array $metadata) {
    [$actor, $owner, $document, $url] = permanentDeletionFixture();
    permanentDeletionDrive($document, metadata: $metadata);

    $this->actingAs($actor)->delete($url, ['confirm_permanent' => 1])->assertSessionHas('error');

    expect($document->fresh()->trashed())->toBeTrue();
    Http::assertNotSent(fn (ClientRequest $request) => $request->method() === 'DELETE');
})->with([
    'folder' => [['mimeType' => 'application/vnd.google-apps.folder']],
    'other owner' => [['owners' => [['permissionId' => 'other-account']]]],
    'shared' => [['shared' => true]],
    'wrong file' => [['id' => 'other-file']],
]);

it('also deletes a document manually placed in Drive trash', function () {
    [$actor, $owner, $document, $url] = permanentDeletionFixture();
    permanentDeletionDrive($document, metadata: ['trashed' => true]);

    $this->actingAs($actor)->delete($url, ['confirm_permanent' => 1])->assertSessionHas('success');

    expect(Dokumen::withTrashed()->find($document->id))->toBeNull();
});

it('forbids non-admins even when they own the employee document', function (string $role) {
    [$actor, $owner, $document, $url] = permanentDeletionFixture('employee');
    $user = User::factory()->create(['role' => $role, 'pegawai_id' => $owner->id, 'is_active' => true]);

    $this->actingAs($user)->deleteJson($url, ['confirm_permanent' => 1])->assertForbidden();

    expect($document->fresh()->trashed())->toBeTrue();
    Http::assertNothingSent();
})->with(['operator', 'kepala', 'staff', 'guru', 'bendahara', 'siswa']);

it('rejects inactive administrators', function () {
    [$actor, $owner, $document, $url] = permanentDeletionFixture();
    $actor->update(['is_active' => false]);

    $response = $this->actingAs($actor)->deleteJson($url, ['confirm_permanent' => 1]);

    expect($response->status())->toBeIn([302, 403]);
    expect($document->fresh()->trashed())->toBeTrue();
    Http::assertNothingSent();
});

it('cannot delete through another owner route', function (string $context) {
    [$actor, $owner, $document] = permanentDeletionFixture($context);
    $other = $context === 'employee' ? Pegawai::factory()->create() : Siswa::factory()->create();
    $prefix = $context === 'employee' ? 'pegawai' : 'siswa';

    $this->actingAs($actor)->deleteJson(route($prefix.'.dokumen.force-delete', [$other, $document]), ['confirm_permanent' => 1])->assertNotFound();

    expect($document->fresh()->trashed())->toBeTrue();
    Http::assertNothingSent();
})->with(['student', 'employee']);

it('rechecks trash state when an old model was restored elsewhere', function () {
    [$actor, $owner, $document] = permanentDeletionFixture();
    $document->fresh()->restore();
    $this->actingAs($actor);

    expect(fn () => app(DokumenStorage::class)->permanentlyDelete($document))->toThrow(Illuminate\Validation\ValidationException::class);

    expect($document->fresh()->trashed())->toBeFalse();
    Http::assertNothingSent();
});

it('keeps normal trash and restore reversible without contacting Drive', function () {
    [$actor, $owner, $document] = permanentDeletionFixture(trash: false);

    $this->actingAs($actor)->delete(route('dokumen.destroy', $document))->assertSessionHas('success');
    expect($document->fresh()->trashed())->toBeTrue();
    $this->post(route('dokumen.restore', $document))->assertSessionHas('success');
    expect($document->fresh()->trashed())->toBeFalse();
    Http::assertNothingSent();
});
