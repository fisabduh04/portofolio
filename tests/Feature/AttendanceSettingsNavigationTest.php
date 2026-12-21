<?php

use App\Models\FingerprintMachine;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

uses(Tests\TestCase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
    View::share('errors', new ViewErrorBag);
});

test('machine and configuration links appear only in settings for authorized roles', function (string $role, int $expectedLinks) {
    $this->actingAs(User::factory()->make(['id' => 91, 'role' => $role, 'is_active' => true]));

    $html = (string) $this->view('components.layout.sidebar');

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    foreach (['attendance.fingerprint.index', 'attendance.setting'] as $routeName) {
        $href = route($routeName);
        expect($xpath->query('//a[@href="'.$href.'"]')->length)->toBe($expectedLinks);
        expect($xpath->query('//ul[@id="dropdown-pengaturan"]//a[@href="'.$href.'"]')->length)->toBe($expectedLinks);
    }
})->with([
    'admin' => ['admin', 1],
    'kepala' => ['kepala', 1],
    'operator' => ['operator', 0],
    'bendahara' => ['bendahara', 0],
]);

test('machine and configuration pages activate settings and use its breadcrumb', function (string $routeName, string $viewName) {
    $this->actingAs(User::factory()->make(['id' => 91, 'role' => 'admin', 'is_active' => true]));
    $pageRoute = Route::getRoutes()->getByName($routeName);
    $pageRoute->bind(request());
    request()->setRouteResolver(fn () => $pageRoute);

    $view = $this->view($viewName, [
        'machines' => new LengthAwarePaginator([], 0, 10),
        'pegawais' => new LengthAwarePaginator([], 0, 100),
        'fingerprintMachine' => (new FingerprintMachine)->forceFill(['id' => 1, 'name' => 'Mesin Uji']),
    ]);

    $view->assertSeeText('Pengaturan');
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.(string) $view);
    $xpath = new DOMXPath($document);
    expect($xpath->query('//nav[@aria-label="Breadcrumb"]//span[text()[contains(., "Pengaturan")]]')->length)->toBe(1);
    expect($xpath->query('//nav[@aria-label="Breadcrumb"]//a[@href="'.route('attendance.index').'"]')->length)->toBe(0);
    expect($xpath->query('//button[@aria-controls="dropdown-pengaturan"]/@aria-expanded')->item(0)->nodeValue)->toBe('true');
    expect($xpath->query('//button[@aria-controls="dropdown-kepegawaian"]/@aria-expanded')->item(0)->nodeValue)->toBe('false');
    foreach (['attendance.fingerprint.index', 'attendance.setting'] as $target) {
        expect($xpath->query('//a[@href="'.route($target).'" and not(ancestor::aside) and not(ancestor::nav[@aria-label="Breadcrumb"]) and not(normalize-space(.)="Batal")]')->length)->toBe(0);
    }
})->with([
    ['attendance.fingerprint.index', 'attendance.fingerprint.index'],
    ['attendance.fingerprint.create', 'attendance.fingerprint.create'],
    ['attendance.fingerprint.edit', 'attendance.fingerprint.edit'],
    ['attendance.setting', 'attendance.setting'],
]);

test('personnel page templates do not provide entry points to machine or configuration settings', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views/attendance')));

    foreach ($files as $file) {
        if (! $file->isFile() || $file->getFilename() === 'setting.blade.php' || $file->getPathInfo()->getFilename() === 'fingerprint') {
            continue;
        }

        expect(file_get_contents($file->getPathname()), $file->getPathname())
            ->not->toContain("route('attendance.fingerprint.", "route('attendance.setting')");
    }
});
