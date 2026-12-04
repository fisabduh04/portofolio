<?php

use App\Http\Controllers\SiswaDokumenController;
use App\Http\Requests\IndexDokumenRequest;
use App\Models\Dokumen;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Services\GoogleDriveClient;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

uses(Illuminate\Foundation\Testing\TestCase::class);

beforeEach(function () {
    DB::shouldReceive('connection')->never();
    DB::shouldReceive('getConnections')->andReturn([]);
    View::share('errors', new ViewErrorBag);
    View::share('sekolah', new Sekolah);
    $this->withoutVite();
});

it('renders the shared upload modal separately from the student profile form and with its own document fields', function () {
    $student = Siswa::factory()->make(['id' => 593]);
    $this->actingAs(User::factory()->make(['id' => 1, 'role' => 'admin', 'is_active' => true]));

    $html = view('siswa.input-siswa', ['siswa' => $student])->render();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    expect($xpath->query('//*[@id="student-document-upload"][@data-document-upload-modal]'))->toHaveCount(1);
    expect($xpath->query('//*[@id="student-document-upload"]/ancestor::form'))->toHaveCount(0);
    expect($xpath->query('//*[@id="student-document-upload"]//form//select[@name="jenis_dokumen"]'))->toHaveCount(1);
    expect($xpath->query('//*[@id="student-document-upload"]//input[@name="judul_lainnya"][@disabled]'))->toHaveCount(1);
    expect($xpath->query('//*[@id="student-document-upload"]//input[@name="file"][@form="siswaForm"]'))->toHaveCount(0);
    expect($xpath->query('//input[@name="nama"][@form="siswaForm"]'))->toHaveCount(1);
    expect($html)->toContain('Kartu Keluarga', 'Lainnya', 'student-upload-name');
});

it('keeps the upload modal off the student creation page until the owner has been saved', function () {
    $this->actingAs(User::factory()->make(['id' => 1, 'role' => 'admin', 'is_active' => true]));

    $html = view('siswa.input-siswa')->render();

    expect($html)->toContain('student-documents-save-help')->not->toContain('id="student-document-upload"');
});

it('renders the table and a disabled upload action without pretending an unavailable store is an empty archive', function () {
    $student = Siswa::factory()->make(['id' => 593]);
    $drive = Mockery::mock(GoogleDriveClient::class);
    $drive->shouldNotReceive('connected');
    $schema = Mockery::mock(Illuminate\Database\Schema\Builder::class);
    $schema->shouldReceive('hasTable')->once()->with('dokumens')->andReturn(false);
    Schema::swap($schema);

    $response = (new SiswaDokumenController)->index(IndexDokumenRequest::create('/siswa/593/dokumen'), $student, $drive);
    $data = $response->getData(true);

    expect($data['available'])->toBeFalse();
    expect($data['connected'])->toBeFalse();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect($data['html'])->toContain('Daftar dokumen belum tersedia', '<fieldset disabled', 'Nama dokumen', 'Tindakan')
        ->not->toContain('0 dokumen aktif', 'SQLSTATE', 'Atur koneksi Google Drive');
});

it('renders ready document actions for the current student and escapes uploaded names', function () {
    $student = Siswa::factory()->make(['id' => 593, 'nama' => 'Siswa <script>bad</script>']);
    $document = Dokumen::factory()->make([
        'id' => 1, 'public_id' => '11111111-1111-4111-8111-111111111111', 'siswa_id' => 593,
        'uploaded_by' => 1, 'judul' => 'Akta <img src=x onerror=alert(1)>',
        'original_name' => '<script>file</script>.pdf', 'created_at' => '2026-12-04 09:00:00',
    ]);
    $document->setRelation('uploader', User::factory()->make(['name' => 'Pengunggah']));
    $documents = new LengthAwarePaginator([$document], 1, 10);

    $html = view('dokumen.student-list', [
        'siswa' => $student, 'documents' => $documents, 'trash' => false,
        'names' => Dokumen::STUDENT_NAMES, 'connected' => true, 'available' => true,
    ])->render();

    expect($html)->toContain('data-document-upload-open="student-document-upload"', 'Unduh', 'Ubah', 'Hapus', 'data-confirm=', '/siswa/593/dokumen/', 'Akta &lt;img', '&lt;script&gt;file')
        ->not->toContain('<script>bad</script>', '<img src=x', 'Atur koneksi Google Drive', 'type="file"');
});

it('offers recovery rather than download or rename for trashed documents', function () {
    $student = Siswa::factory()->make(['id' => 593]);
    $document = Dokumen::factory()->make([
        'id' => 1, 'public_id' => '11111111-1111-4111-8111-111111111111', 'siswa_id' => 593,
        'uploaded_by' => 1, 'created_at' => '2026-12-04 09:00:00',
    ]);
    $document->setRelation('uploader', null);

    $html = view('dokumen.student-list', [
        'siswa' => $student, 'documents' => new LengthAwarePaginator([$document], 1, 10),
        'trash' => true, 'names' => Dokumen::STUDENT_NAMES, 'connected' => false, 'available' => true,
    ])->render();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    expect($html)->toContain('Pulihkan', 'Di sampah');
    expect($xpath->query('//a[normalize-space(.)="Unduh"]'))->toHaveCount(0);
    expect($xpath->query('//button[@data-student-document-edit]'))->toHaveCount(0);
});
