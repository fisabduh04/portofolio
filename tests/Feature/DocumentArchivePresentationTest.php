<?php

use App\Models\Dokumen;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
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

function archiveRequest(array $query = []): void
{
    $request = Request::create('/dokumen', 'GET', $query);
    $route = (new Route('GET', 'dokumen', static fn (): string => ''))->name('dokumen.index');
    $request->setRouteResolver(static fn (): Route => $route);
    app()->instance('request', $request);
    URL::setRequest($request);
}

/** @param array<string, mixed> $overrides */
function archiveHtml(array $overrides = []): string
{
    return view('dokumen.index', array_replace([
        'dokumens' => new LengthAwarePaginator([], 0, 15),
        'filters' => [], 'categories' => Dokumen::CATEGORIES,
        'configured' => true, 'connected' => true,
    ], $overrides))->render();
}

function archiveXPath(string $html): DOMXPath
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);

    return new DOMXPath($dom);
}

it('shows one page heading and an active archive submenu inside the expanded master menu', function () {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => 'admin', 'is_active' => true]));

    $xpath = archiveXPath(archiveHtml());

    expect($xpath->query('//h1[normalize-space(.)="Arsip Dokumen"]'))->toHaveCount(1);
    expect($xpath->query('//ul[@id="dropdown-akademik"]//a[@aria-current="page"][normalize-space(.)="Arsip Dokumen"]'))->toHaveCount(1);
    expect($xpath->query('//button[@aria-controls="dropdown-akademik"][@aria-expanded="true"]'))->toHaveCount(1);
});

it('hides the archive menu from roles without document permission', function (string $role) {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => $role, 'is_active' => true]));

    $xpath = archiveXPath(view('components.layout.sidebar')->render());

    expect($xpath->query('//a[normalize-space(.)="Arsip Dokumen"]'))->toHaveCount(0);
})->with(['operator', 'guru', 'siswa', 'staff', 'bendahara']);

it('hides the archive submenu from an inactive administrator', function () {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => 'admin', 'is_active' => false]));

    $xpath = archiveXPath(view('components.layout.sidebar')->render());

    expect($xpath->query('//a[normalize-space(.)="Arsip Dokumen"]'))->toHaveCount(0);
});

it('links administrators to drive settings and distinguishes stored authorization from a verified connection', function () {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => 'admin', 'is_active' => true]));

    $connected = archiveHtml();
    $disconnected = archiveHtml(['connected' => false]);
    $unconfigured = archiveHtml(['connected' => false, 'configured' => false]);
    $xpath = archiveXPath($connected);
    $settingsUrl = route('settings.google-drive.edit');

    expect($connected)->toContain('Izin tersimpan', 'Pengaturan Google Drive');
    expect($xpath->query('//a[@href="'.$settingsUrl.'"]'))->toHaveCount(2);
    expect($disconnected)->toContain('Belum terhubung', 'Pengaturan Google Drive');
    expect($unconfigured)->toContain('Belum disiapkan', 'Pengaturan Google Drive');
});

it('keeps csrf protected reauthorization available to existing authorized school managers', function () {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => 'kepala', 'is_active' => true]));

    $xpath = archiveXPath(archiveHtml());

    expect($xpath->query('//form[@action="'.route('google-drive.connect').'"][@method="POST"]//input[@name="_token"]'))->toHaveCount(1);
});

it('preserves search owner and category when switching archive status and resets only the filters', function () {
    archiveRequest(['trash' => 1]);
    $this->actingAs(User::factory()->make(['role' => 'admin', 'is_active' => true]));
    $filters = ['search' => 'Akta siswa', 'owner_type' => 'siswa', 'kategori' => 'identitas'];

    $xpath = archiveXPath(archiveHtml(['filters' => $filters]));

    $activeUrl = $xpath->query('//nav[@aria-label="Status arsip"]//a[normalize-space(.)="Dokumen aktif"]')->item(0)->getAttribute('href');
    parse_str(parse_url($activeUrl, PHP_URL_QUERY), $activeQuery);
    expect($activeQuery)->toBe($filters);
    $trashUrl = $xpath->query('//nav[@aria-label="Status arsip"]//a[@aria-current="page"]')->item(0)->getAttribute('href');
    parse_str(parse_url($trashUrl, PHP_URL_QUERY), $trashQuery);
    expect($trashQuery)->toBe([...$filters, 'trash' => '1']);
    $reset = $xpath->query('//a[normalize-space(.)="Reset filter"]')->item(0)->getAttribute('href');
    parse_str(parse_url($reset, PHP_URL_QUERY), $resetQuery);
    expect($resetQuery)->toBe(['trash' => '1']);
    expect($xpath->query('//select[@name="owner_type"]/option[@value="siswa"][@selected]'))->toHaveCount(1);
    expect($xpath->query('//select[@name="kategori"]/option[@value="identitas"][@selected]'))->toHaveCount(1);
});

it('escapes file and owner names while retaining download and confirmed delete actions', function () {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => 'admin', 'is_active' => true]));
    $document = Dokumen::factory()->make([
        'id' => 1, 'public_id' => '11111111-1111-4111-8111-111111111111',
        'siswa_id' => 593, 'uploaded_by' => 1,
        'judul' => 'Akta <script>bad</script>', 'original_name' => '<img src=x>.pdf',
        'created_at' => '2026-12-04 10:30:00',
    ]);
    $document->setRelations([
        'siswa' => Siswa::factory()->make(['id' => 593, 'nama' => 'Nama <script>bad</script>', 'nipd' => '01234']),
        'pegawai' => null, 'uploader' => User::factory()->make(), 'deleter' => null,
    ]);

    $html = archiveHtml(['dokumens' => new LengthAwarePaginator([$document], 1, 15)]);
    $xpath = archiveXPath($html);

    expect($html)->toContain('Akta &lt;script&gt;', 'Nama &lt;script&gt;', '&lt;img src=x&gt;.pdf')->not->toContain('<script>bad</script>', '<img src=x>');
    expect($xpath->query('//table//a[@aria-label="Unduh dokumen"]'))->toHaveCount(1);
    expect($xpath->query('//table//button[@aria-label="Pratinjau dokumen"][@data-document-preview-url]'))->toHaveCount(1);
    expect($xpath->query('//*[@data-document-preview]'))->toHaveCount(1);
    expect($xpath->query('//form[@data-document-confirm]//input[@name="_method"][@value="DELETE"]'))->toHaveCount(1);
});

it('distinguishes an empty filtered result from an empty archive', function () {
    archiveRequest();
    $this->actingAs(User::factory()->make(['role' => 'admin', 'is_active' => true]));

    $empty = archiveHtml();
    $filtered = archiveHtml(['filters' => ['search' => 'Tidak ditemukan']]);

    expect($empty)->toContain('Belum ada dokumen');
    expect($filtered)->toContain('Dokumen tidak ditemukan', 'Reset filter');
});
