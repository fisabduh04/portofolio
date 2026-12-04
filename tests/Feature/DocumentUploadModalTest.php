<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

uses(Illuminate\Foundation\Testing\TestCase::class);

beforeEach(function () {
    DB::shouldReceive('connection')->never();
    DB::shouldReceive('getConnections')->andReturn([]);
    View::share('errors', new ViewErrorBag);
});

it('renders an accessible multipart upload form with a csrf token and real progress region', function () {
    $html = Blade::render('<x-modal.upload-dokumen id="student-upload" action="/siswa/593/dokumen" />');
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    expect($xpath->query('//form[@method="POST"][@enctype="multipart/form-data"][@action="/siswa/593/dokumen"]'))->toHaveCount(1);
    expect($xpath->query('//input[@name="_token"]'))->toHaveCount(1);
    expect($xpath->query('//input[@id="student-upload-file"][@name="file"][@required]'))->toHaveCount(1);
    expect($xpath->query('//label[@data-document-upload-dropzone][@for="student-upload-file"]//input[@type="file"]'))->toHaveCount(1);
    expect($xpath->query('//input[@id="student-upload-file"][@aria-label]'))->toHaveCount(1);
    expect($html)->toContain('Seret satu berkas ke sini', 'atau klik untuk memilih berkas');
    expect($xpath->query('//*[@id="student-upload"][@aria-labelledby="student-upload-title"][@aria-hidden="true"]'))->toHaveCount(1);
    expect($xpath->query('//*[@role="progressbar"][@aria-valuenow="0"][@aria-valuemax="100"]'))->toHaveCount(1);
    expect($xpath->query('//*[@data-document-upload-processing][@hidden]'))->toHaveCount(1);
    expect($xpath->query('//*[@data-document-upload-processing]//*[@role="progressbar"][@aria-label][not(@aria-valuenow)]'))->toHaveCount(1);
    expect($xpath->query('//*[@data-document-upload-processing]//svg'))->toHaveCount(0);
    expect($xpath->query('//button[@data-document-upload-clear][@aria-label="Hapus pilihan berkas"][@title="Hapus pilihan berkas"]/svg[@aria-hidden="true"]'))->toHaveCount(1);
    expect($xpath->query('//button[@data-document-upload-clear]/span[@class="sr-only"]'))->toHaveCount(1);
    expect($html)->toContain('1. Pengiriman ke server', '2. Memeriksa dan menyimpan dokumen', 'Penyimpanan belum dikonfirmasi selesai.');
    expect($html)->toContain('data-document-upload-open="student-upload"', 'Maksimal 5 MB', 'Unggah dokumen', 'Batal');
});

it('accepts module specific fields and multiple file configuration without embedding an owner selector', function () {
    $html = Blade::render(<<<'BLADE'
        <x-modal.upload-dokumen id="employee-upload" action="/pegawai/118/dokumen" accept=".pdf,.docx" :max-size-mb="10" :multiple="true" file-name="documents">
            <x-form.select name="jenis_dokumen" id="employee-document-kind" label="Nama dokumen" :options="['ijazah' => 'Ijazah', 'lainnya' => 'Lainnya']" required />
        </x-modal.upload-dokumen>
        BLADE);

    expect($html)->toContain('name="documents[]"', 'multiple', 'accept=".pdf,.docx"', 'data-max-size-bytes="10485760"', 'employee-document-kind', 'Ijazah', 'Lainnya')
        ->not->toContain('name="owner_id"', 'name="siswa_id"', 'name="pegawai_id"');
});

it('escapes configurable text and supports distinct modal identifiers without forcing a trigger', function () {
    $html = Blade::render(<<<'BLADE'
        <x-modal.upload-dokumen id="upload-a" action="/documents" :title="$title" :show-trigger="false" />
        <x-modal.upload-dokumen id="upload-b" action="/documents" />
        BLADE, ['title' => '<script>alert("xss")</script>']);

    expect($html)->not->toContain('<script>', 'data-document-upload-open="upload-a"')
        ->toContain('&lt;script&gt;', 'id="upload-a-file"', 'id="upload-b-file"', 'data-document-upload-open="upload-b"');
});
