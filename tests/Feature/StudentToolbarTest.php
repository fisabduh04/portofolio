<?php

use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    View::share('sekolah', new Sekolah);
});

it('keeps student toolbar actions reachable with accessible search and the existing bulk action hooks', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $student = Siswa::factory()->create(['nama' => 'Siswa Pencarian']);
    $response = $this->actingAs($actor)->get(route('siswa.index', ['search' => 'Siswa Pencarian', 'perPage' => 25]))
        ->assertOk()->assertSee($student->nama)->assertSee('Kartu QR');
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $toolbar = '//div[@aria-label="Toolbar data siswa"]';
    foreach (['siswa.create', 'barcode-cards.index', 'exportsiswa'] as $route) {
        expect($xpath->query($toolbar.'//a[@href="'.route($route).'"]')->length)->toBe(1);
    }
    expect($xpath->query($toolbar.'//button[@data-modal-target="small-modal"]')->length)->toBe(1);
    expect($xpath->query($toolbar.'//button[@id="bulk-delete-btn" and @data-modal-target="popup-modal-bulk"]')->length)->toBe(1);
    expect($xpath->query($toolbar.'//label[@for="student-search"]')->item(0)->textContent)->toBe('Cari siswa');
    expect($xpath->query($toolbar.'//input[@id="student-search" and @name="search"]')->item(0)->getAttribute('value'))->toBe('Siswa Pencarian');
    expect($xpath->query($toolbar.'//input[@name="perPage"]')->item(0)->getAttribute('value'))->toBe('25');
});

it('does not grant the student toolbar to teacher or payroll accounts', function (string $role) {
    $actor = User::factory()->create(['role' => $role, 'is_active' => 1]);
    $this->actingAs($actor)->get(route('siswa.index'))->assertForbidden();
})->with(['guru', 'bendahara']);
