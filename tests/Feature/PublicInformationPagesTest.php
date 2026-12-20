<?php

use App\Models\Sekolah;
use Illuminate\Support\Facades\View;

uses(Tests\TestCase::class);

it('serves information without login and keeps navigation on the school subdomain', function (string $path, string $heading) {
    $response = $this->get('https://smk.edusantri.test'.$path);

    $response->assertOk()
        ->assertSee($heading)
        ->assertSee('Arsip Dokumen Sekolah')
        ->assertSee('href="https://smk.edusantri.test/tentang-aplikasi"', false)
        ->assertSee('href="https://smk.edusantri.test/kebijakan-privasi"', false)
        ->assertSee('href="https://smk.edusantri.test/ketentuan-layanan"', false)
        ->assertSee('href="https://smk.edusantri.test/login"', false);
})->with([
    ['/tentang-aplikasi', 'Tentang aplikasi'],
    ['/kebijakan-privasi', 'Kebijakan privasi'],
    ['/ketentuan-layanan', 'Ketentuan layanan'],
]);

it('explains drive access revocation and retention without exposing credentials', function () {
    config(['services.google_drive.client_secret' => 'private-google-secret-for-test']);

    $response = $this->get('/kebijakan-privasi');

    $response->assertSee('Google Drive')
        ->assertSee('https://myaccount.google.com/connections', false)
        ->assertSee('tidak otomatis menghapus berkas')
        ->assertSee('Belum ada penghapusan otomatis')
        ->assertDontSee('private-google-secret-for-test');
});

it('escapes the school name on the public homepage', function () {
    View::share('sekolah', new Sekolah(['nama_sekolah' => '<script>alert(1)</script>']));

    $response = $this->get('/tentang-aplikasi');

    $response->assertSee('<script>alert(1)</script>')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('uses the installed school identity without retaining the original school or domain in public content', function () {
    View::share('sekolah', new Sekolah(['nama_sekolah' => 'Sekolah Kedua']));

    $this->get('https://sekolah-kedua.test/tentang-aplikasi')->assertSee('Sekolah Kedua')
        ->assertSee('href="https://sekolah-kedua.test/kebijakan-privasi"', false)
        ->assertDontSee('AL-MIFTAH')->assertDontSee('Edusantri');
});

it('makes policy links available before the user signs in', function () {
    View::share('sekolah', new Sekolah);

    $response = $this->get('/login');

    $response->assertSee('href="'.route('public.about').'"', false)
        ->assertSee('href="'.route('public.privacy').'"', false)
        ->assertSee('href="'.route('public.terms').'"', false);
});

it('keeps the document archive behind authentication', function () {
    $response = $this->get('/dokumen');

    $response->assertRedirect(route('login'));
});
