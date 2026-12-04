<?php

use App\Models\Dokumen;
use App\Models\Siswa;
use App\Models\User;
use App\Services\DokumenStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

uses(Tests\AccountDatabaseTestCase::class);

beforeEach(function () {
    Http::preventStrayRequests();
});

it('requires login before any preview bytes are returned', function () {
    $this->get('/dokumen/11111111-1111-4111-8111-111111111111/preview')->assertRedirect('/login');
});

it('returns private inline pdf bytes after authorization and verified storage retrieval', function () {
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = Dokumen::factory()->create(['uploaded_by' => $actor->id]);
    $pdf = "%PDF-1.7\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF";
    $this->mock(DokumenStorage::class)->shouldReceive('download')->once()->withArgs(fn (Dokumen $file): bool => $file->is($document))->andReturn($pdf);

    $response = $this->actingAs($actor)->get(route('dokumen.preview', $document))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'self'; form-action 'none'; base-uri 'none'")
        ->assertContent($pdf)
        ->assertHeader('Content-Disposition', 'inline; filename="dokumen-uji.pdf"');
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
});

it('serves validated images with their real MIME type and rejects unsupported types before reading storage', function () {
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = Dokumen::factory()->create(['uploaded_by' => $actor->id, 'mime_type' => 'image/jpeg', 'extension' => 'jpg']);
    $image = UploadedFile::fake()->image('preview.jpg', 16, 16)->getContent();
    $storage = $this->mock(DokumenStorage::class);
    $storage->shouldReceive('download')->once()->andReturn($image);

    $this->actingAs($actor)->get(route('dokumen.preview', $document))->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertContent($image);
    $document->forceFill(['mime_type' => 'text/html'])->save();
    $this->getJson(route('dokumen.preview', $document))->assertUnsupportedMediaType();
});

it('refuses preview access to roles that cannot view documents', function (string $role) {
    $actor = User::factory()->create(['role' => $role, 'is_active' => true]);
    $document = Dokumen::factory()->create();
    $this->mock(DokumenStorage::class)->shouldNotReceive('download');

    $this->actingAs($actor)->getJson(route('dokumen.preview', $document))->assertForbidden();
})->with(['operator', 'guru', 'siswa', 'staff', 'bendahara']);

it('refuses a document bound to a different student before storage retrieval', function () {
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = Dokumen::factory()->create(['uploaded_by' => $actor->id]);
    $other = Siswa::factory()->create();
    $this->mock(DokumenStorage::class)->shouldNotReceive('download');

    $this->actingAs($actor)->getJson(route('siswa.dokumen.preview', ['siswa' => $other, 'document' => $document]))->assertNotFound();
});

it('redirects a correctly scoped student preview to the same protected document endpoint', function () {
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = Dokumen::factory()->create(['uploaded_by' => $actor->id]);

    $this->actingAs($actor)->get(route('siswa.dokumen.preview', ['siswa' => $document->siswa, 'document' => $document]))
        ->assertRedirect(route('dokumen.preview', $document));
});

it('does not expose pending or trashed documents', function (bool $trashed) {
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = Dokumen::factory()->create(['uploaded_by' => $actor->id, 'status' => $trashed ? 'ready' : 'uploading']);
    if ($trashed) {
        $document->delete();
    }
    $this->mock(DokumenStorage::class)->shouldNotReceive('download');

    $response = $this->actingAs($actor)->getJson(route('dokumen.preview', $document));
    if ($trashed) {
        $response->assertNotFound();
    } else {
        $response->assertForbidden();
    }
})->with([false, true]);

it('rejects active content disguised as pdf and reports storage failure without leaking details', function () {
    $actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $document = Dokumen::factory()->create(['uploaded_by' => $actor->id]);
    $this->mock(DokumenStorage::class)->shouldReceive('download')->once()->andReturn('<html><script>alert(1)</script></html>');
    $this->actingAs($actor)->getJson(route('dokumen.preview', $document))->assertUnsupportedMediaType();

    $this->mock(DokumenStorage::class)->shouldReceive('download')->once()->andThrow(new RuntimeException('secret-token-private-path'));
    $this->getJson(route('dokumen.preview', $document))->assertServiceUnavailable()
        ->assertJsonPath('message', 'Pratinjau belum tersedia. Periksa kembali koneksi dan keutuhan berkas.')
        ->assertDontSee('secret-token-private-path');
});
