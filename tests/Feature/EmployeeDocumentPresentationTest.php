<?php

use App\Http\Controllers\PegawaiDokumenController;
use App\Http\Requests\IndexPegawaiDokumenRequest;
use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\GoogleDriveClient;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

uses(Illuminate\Foundation\Testing\TestCase::class);

it('shows permanent deletion only to active administrators viewing trash with a confirmation form', function (string $role, bool $active, bool $trash, bool $visible) {
    $employee = Pegawai::factory()->make(['id' => 593]);
    $document = Dokumen::factory()->make(['id' => 42, 'public_id' => '00000000-0000-4000-8000-000000000042', 'created_at' => now(), 'deleted_at' => $trash ? now() : null]);
    $document->setRelation('uploader', null);
    $this->actingAs(User::factory()->make(['id' => 1, 'role' => $role, 'is_active' => $active]));

    $html = view('components.document-actions', ['document' => $document, 'employee' => $employee, 'trash' => $trash])->render();

    if ($visible) {
        expect($html)->toContain('data-permanent-delete', 'confirm_permanent', 'data-employee-document-action', 'tidak dapat dibatalkan', 'Hapus permanen');
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        expect($xpath->query('//form[@data-permanent-delete][@data-confirm]//input[@name="_method"][@value="DELETE"]'))->toHaveCount(1);
        expect($xpath->query('//form[@data-permanent-delete]//input[@name="_token"]'))->toHaveCount(1);
    } else {
        expect($html)->not->toContain('data-permanent-delete');
    }
})->with([
    'admin trash' => ['admin', true, true, true],
    'admin active' => ['admin', true, false, false],
    'inactive admin' => ['admin', false, true, false],
    'operator' => ['operator', true, true, false],
    'employee' => ['guru', true, true, false],
]);

beforeEach(function () {
    DB::shouldReceive('connection')->never();
    DB::shouldReceive('getConnections')->andReturn([]);
    View::share('errors', new ViewErrorBag);
    View::share('sekolah', new Sekolah);
    $this->withoutVite();
});

it('renders the shared upload modal separately from the employee profile form and with its own document fields', function () {
    $employee = Pegawai::factory()->make(['id' => 593]);
    $this->actingAs(User::factory()->make(['id' => 1, 'role' => 'admin', 'is_active' => true]));

    $html = view('pegawai.input-pegawai', ['pegawai' => $employee])->render();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    expect($xpath->query('//*[@id="employee-document-upload"][@data-document-upload-modal]'))->toHaveCount(1);
    expect($xpath->query('//*[@id="employee-document-upload"]/ancestor::form'))->toHaveCount(0);
    expect($xpath->query('//*[@id="employee-document-upload"]//form//select[@name="jenis_dokumen"]'))->toHaveCount(1);
    expect($xpath->query('//*[@id="employee-document-upload"]//input[@name="judul_lainnya"][@disabled]'))->toHaveCount(1);
    expect($xpath->query('//*[@id="employee-document-upload"]//input[@name="file"][@form="pegawaiForm"]'))->toHaveCount(0);
    expect($xpath->query('//input[@name="name"][@form="pegawaiForm"]'))->toHaveCount(1);
    expect($xpath->query('//*[@data-employee-profile-layout]//input[not(ancestor::*[@data-document-upload-modal])][not(@form="pegawaiForm")]'))->toHaveCount(0);
    expect($xpath->query('//*[@data-employee-profile-layout]//select[not(ancestor::*[@data-document-upload-modal])][not(@form="pegawaiForm")]'))->toHaveCount(0);
    expect($xpath->query('//*[@data-employee-profile-layout]//textarea[not(ancestor::*[@data-document-upload-modal])][not(@form="pegawaiForm")]'))->toHaveCount(0);
    expect($html)->toContain('Kartu Keluarga', 'Lainnya', 'employee-upload-name');
});

it('keeps the upload modal off the employee creation page until the owner has been saved', function () {
    $this->actingAs(User::factory()->make(['id' => 1, 'role' => 'admin', 'is_active' => true]));

    $html = view('pegawai.input-pegawai')->render();

    expect($html)->toContain('employee-documents-save-help')->not->toContain('id="employee-document-upload"');
});

it('renders the table and a disabled upload action without pretending an unavailable store is an empty archive', function () {
    $employee = Pegawai::factory()->make(['id' => 593]);
    $drive = Mockery::mock(GoogleDriveClient::class);
    $drive->shouldNotReceive('connected');
    $schema = Mockery::mock(Illuminate\Database\Schema\Builder::class);
    $schema->shouldReceive('hasTable')->once()->with('dokumens')->andReturn(false);
    Schema::swap($schema);

    $response = (new PegawaiDokumenController)->index(IndexPegawaiDokumenRequest::create('/pegawai/593/dokumen'), $employee, $drive);
    $data = $response->getData(true);

    expect($data['available'])->toBeFalse();
    expect($data['connected'])->toBeFalse();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect($data['html'])->toContain('Daftar dokumen belum tersedia', '<fieldset disabled', 'Nama dokumen', 'Tindakan')
        ->not->toContain('0 dokumen aktif', 'SQLSTATE', 'Atur koneksi Google Drive');
});

it('renders ready document actions for the current employee and escapes uploaded names', function () {
    $employee = Pegawai::factory()->make(['id' => 593, 'name' => 'Pegawai <script>bad</script>']);
    $document = Dokumen::factory()->make([
        'id' => 1, 'public_id' => '11111111-1111-4111-8111-111111111111', 'siswa_id' => null, 'pegawai_id' => 593,
        'uploaded_by' => 1, 'judul' => 'Akta <img src=x onerror=alert(1)>',
        'original_name' => '<script>file</script>.pdf', 'created_at' => '2026-12-04 09:00:00',
    ]);
    $document->setRelation('uploader', User::factory()->make(['name' => 'Pengunggah']));
    $documents = new LengthAwarePaginator([$document], 1, 10);

    $html = view('dokumen.employee-list', [
        'pegawai' => $employee, 'documents' => $documents, 'trash' => false,
        'names' => Dokumen::EMPLOYEE_NAMES, 'connected' => true, 'available' => true,
    ])->render();

    expect($html)->toContain('data-document-upload-open="employee-document-upload"', 'Unduh', 'Ubah', 'Hapus', 'data-confirm=', '/pegawai/593/dokumen/', 'Akta &lt;img', '&lt;script&gt;file')
        ->not->toContain('<script>bad</script>', '<img src=x', 'Atur koneksi Google Drive', 'type="file"');
});

it('offers recovery rather than download or rename for trashed documents', function () {
    $employee = Pegawai::factory()->make(['id' => 593]);
    $document = Dokumen::factory()->make([
        'id' => 1, 'public_id' => '11111111-1111-4111-8111-111111111111', 'siswa_id' => null, 'pegawai_id' => 593,
        'uploaded_by' => 1, 'created_at' => '2026-12-04 09:00:00',
    ]);
    $document->setRelation('uploader', null);

    $html = view('dokumen.employee-list', [
        'pegawai' => $employee, 'documents' => new LengthAwarePaginator([$document], 1, 10),
        'trash' => true, 'names' => Dokumen::EMPLOYEE_NAMES, 'connected' => false, 'available' => true,
    ])->render();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    expect($html)->toContain('Pulihkan', 'Di sampah');
    expect($xpath->query('//a[normalize-space(.)="Unduh"]'))->toHaveCount(0);
    expect($xpath->query('//button[@data-employee-document-edit]'))->toHaveCount(0);
});
