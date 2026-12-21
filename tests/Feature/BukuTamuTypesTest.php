<?php

use App\Models\BukuTamu;
use App\Models\Sekolah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Http::preventStrayRequests();
    Storage::fake('document_credentials');
    View::share('sekolah', new Sekolah);
});

/** @return array<string, mixed> */
function typedGuestPayload(string $type): array
{
    return ['jenis' => $type, 'submission_key' => (string) Str::uuid(), 'nama' => 'Pengunjung Pengujian',
        'kategori' => $type === 'dinas' ? 'instansi' : ($type === 'bk' ? 'siswa' : 'wali'),
        'instansi' => $type === 'dinas' ? 'Instansi Pengujian' : null, 'alamat' => 'Jalan Pengujian',
        'nama_wali' => $type === 'bk' ? 'Wali Pengujian' : null, 'kelas_siswa' => $type === 'bk' ? 'XI TKJ 1' : null,
        'penerima' => 'guru_bk', 'keperluan' => 'Kunjungan administrasi', 'jumlah_orang' => 2, 'consent' => '1'];
}

it('provides matching public manual and QR forms and stores each guestbook type', function (string $type) {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $this->get(route('buku-tamu.public.create', ['jenis' => $type]))->assertOk()
        ->assertSee(BukuTamu::TYPES[$type])->assertSee('name="penerima"', false)->assertDontSee('name="pegawai_id"', false);
    $this->actingAs($actor)->get(route('buku-tamu.create', ['jenis' => $type]))->assertOk()
        ->assertSee('name="'.($type === 'bk' ? 'nama_wali' : 'nama').'"', false);
    $this->get(route('buku-tamu.qr', ['jenis' => $type]))->assertOk()
        ->assertSee(route('buku-tamu.public.create', ['jenis' => $type]), false);
    $data = typedGuestPayload($type);

    $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
        ->post(route('buku-tamu.store'), $data)->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('buku_tamus', ['jenis' => $type, 'nama' => 'Pengunjung Pengujian', 'tujuan' => 'Guru BK',
        'instansi' => $data['instansi'], 'alamat' => 'Jalan Pengujian', 'nama_wali' => $data['nama_wali'], 'kelas_siswa' => $data['kelas_siswa']]);
    $publicData = [...$data, 'submission_key' => (string) Str::uuid()];
    $this->withSession(['buku_tamu_keys' => [$publicData['submission_key'] => now()->timestamp]])
        ->post(route('buku-tamu.public.store'), $publicData)->assertSessionHasNoErrors()
        ->assertRedirect(route('buku-tamu.public.create', $type === 'umum' ? [] : ['jenis' => $type]));
    $this->assertDatabaseHas('buku_tamus', ['submission_key' => $publicData['submission_key'], 'jenis' => $type, 'status' => 'menunggu', 'created_by' => null]);
    Http::assertNothingSent();
})->with(['dinas', 'umum', 'bk']);

it('validates type specific fields and recipients before saving a visit', function () {
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    $cases = [
        ['dinas', ['instansi' => null], 'instansi'], ['dinas', ['alamat' => null], 'alamat'],
        ['bk', ['nama_wali' => null], 'nama_wali'], ['bk', ['kelas_siswa' => null], 'kelas_siswa'],
        ['umum', ['penerima' => 'unknown'], 'penerima'], ['umum', ['penerima' => 'lainnya'], 'penerima_lainnya'],
        ['umum', ['kategori' => 'instansi'], 'kategori'], ['umum', ['jenis' => 'unknown'], 'jenis'],
        ['umum', ['guardian_signature' => '[[[0,0],[100,40]]]'], 'guardian_signature'],
    ];

    foreach ($cases as [$type, $changes, $field]) {
        $data = array_replace(typedGuestPayload($type), $changes);
        $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
            ->post(route('buku-tamu.store'), $data)->assertSessionHasErrors($field);
    }

    $this->assertDatabaseCount('buku_tamus', 0);
    Http::assertNothingSent();
});

it('derives the recipient from the dropdown and accepts a manually named other recipient', function () {
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    foreach (['kepala_sekolah' => 'Kepala Sekolah', 'waka_kurikulum' => 'Waka Kurikulum', 'waka_humas' => 'Waka Humas',
        'waka_sarpras' => 'Waka Sarpras', 'waka_kesiswaan' => 'Waka Kesiswaan', 'guru_bk' => 'Guru BK', 'lainnya' => 'Petugas Perpustakaan'] as $recipient => $expected) {
        $data = [...typedGuestPayload('umum'), 'penerima' => $recipient, 'penerima_lainnya' => 'Petugas Perpustakaan', 'tujuan' => 'Spoofed destination'];
        $this->withSession(['buku_tamu_keys' => [$data['submission_key'] => now()->timestamp]])
            ->post(route('buku-tamu.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('buku_tamus', ['submission_key' => $data['submission_key'], 'tujuan' => $expected,
            'penerima_lainnya' => $recipient === 'lainnya' ? 'Petugas Perpustakaan' : null]);
    }
    Http::assertNothingSent();
});

it('separates guestbook lists counters and print reports and keeps the selected type in navigation', function () {
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    foreach (array_keys(BukuTamu::TYPES) as $type) {
        BukuTamu::factory()->create(['jenis' => $type, 'nama' => 'PRIVATE-'.$type, 'alamat' => 'SEARCH-ALL', 'status' => 'menunggu']);
    }
    $this->actingAs($actor);

    foreach (array_keys(BukuTamu::TYPES) as $type) {
        $response = $this->get(route('buku-tamu.index', ['jenis' => $type, 'search' => 'SEARCH-ALL']))->assertOk()->assertSee('PRIVATE-'.$type)
            ->assertSee(route('buku-tamu.create', ['jenis' => $type]), false);
        expect($response->viewData('todayCount'))->toBe(1);
        expect($response->viewData('waitingCount'))->toBe(1);
        $report = $this->get(route('buku-tamu.export', ['jenis' => $type, 'search' => 'SEARCH-ALL', 'format' => 'print']))->assertOk()->assertSee('PRIVATE-'.$type);
        foreach (array_diff(array_keys(BukuTamu::TYPES), [$type]) as $other) {
            $response->assertDontSee('PRIVATE-'.$other);
            $report->assertDontSee('PRIVATE-'.$other);
        }
    }
    Http::assertNothingSent();
});

it('keeps the original type and signatures immutable while auditing corrections', function () {
    $visit = BukuTamu::factory()->create(['jenis' => 'bk', 'kategori' => 'siswa', 'nama_wali' => 'Wali Lama', 'kelas_siswa' => 'XI A']);
    $actor = User::factory()->create(['role' => 'operator', 'is_active' => 1]);
    $data = [...$visit->only(BukuTamu::EDITABLE), 'jenis' => 'bk', 'version' => 0, 'nama_wali' => 'Wali Dikoreksi'];
    $this->actingAs($actor)->put(route('buku-tamu.update', $visit), $data)->assertSessionHasNoErrors();
    expect($visit->fresh()->nama_wali)->toBe('Wali Dikoreksi');
    expect($visit->logs()->first()->changes['nama_wali']['before'])->toBe('Wali Lama');
    $this->put(route('buku-tamu.update', $visit), [...$data, 'jenis' => 'umum', 'version' => 1])->assertSessionHasErrors('jenis');
    $this->put(route('buku-tamu.update', $visit), [...$data, 'guardian_signature' => '[]', 'version' => 1])->assertSessionHasErrors('guardian_signature');
    expect($visit->fresh()->jenis)->toBe('bk');
    Http::assertNothingSent();
});

it('escapes new institution address guardian class and custom recipient fields in management views', function () {
    $this->actingAs(User::factory()->create(['role' => 'operator', 'is_active' => 1]));
    $cases = [
        'dinas' => ['instansi' => '<script>institution</script>', 'alamat' => '<script>address</script>'],
        'bk' => ['nama_wali' => '<script>guardian</script>', 'kelas_siswa' => '<script>class</script>'],
    ];
    foreach ($cases as $type => $fields) {
        $fields['penerima_lainnya'] = '<script>recipient</script>';
        $visit = BukuTamu::factory()->create(['jenis' => $type, 'kategori' => $type === 'dinas' ? 'instansi' : 'siswa',
            'penerima' => 'lainnya', 'tujuan' => $fields['penerima_lainnya'], ...$fields]);
        foreach (['buku-tamu.show' => $visit, 'buku-tamu.edit' => $visit,
            'buku-tamu.index' => ['jenis' => $type], 'buku-tamu.export' => ['jenis' => $type, 'format' => 'print']] as $route => $parameters) {
            $response = $this->get(route($route, $parameters))->assertOk();
            foreach ($fields as $value) {
                $response->assertSee(e($value), false)->assertDontSee($value, false);
            }
        }
    }
    Http::assertNothingSent();
});
