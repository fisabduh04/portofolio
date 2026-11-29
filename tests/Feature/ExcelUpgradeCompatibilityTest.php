<?php

use App\Exports\AbsensiPegawaiExport;
use App\Exports\KelasExport;
use App\Exports\KelasSiswaExport;
use App\Exports\MapelExport;
use App\Exports\RekapBulananExport;
use App\Exports\RekapHarianExport;
use App\Exports\RekapTahunanExport;
use App\Exports\SiswaExport;
use App\Imports\ImportMapel;
use App\Imports\KelasImport;
use App\Imports\KelasSiswaImport;
use App\Imports\SiswaImport;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Mapel;
use App\Models\Pegawai;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\Tahun;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

uses(Tests\TestCase::class);

it('imports exported master records without duplicating their existing relationships', function () {
    $this->artisan('migrate', ['--no-interaction' => true])->assertExitCode(0);
    $kelas = Kelas::factory()->create(['ket' => 'Kelas uji']);
    $siswa = Siswa::factory()->create(['nipd' => '12345', 'nama' => 'Siswa Uji']);
    $tahun = Tahun::factory()->create();
    $mapel = Mapel::factory()->create(['jurusan_id' => $kelas->jurusan_id, 'ket' => 'Aktif']);
    $assignment = KelasSiswa::create(['siswa_id' => $siswa->id, 'kelas_id' => $kelas->id, 'tahun_id' => $tahun->id, 'ket' => 'Penempatan uji']);

    foreach ([
        [new KelasExport, new KelasImport, 'B2', $kelas->kelas],
        [new MapelExport([$mapel->id]), new ImportMapel, 'B2', $mapel->mapel],
        [new SiswaExport([$siswa->id]), new SiswaImport, 'A2', 'Siswa Uji'],
        [new KelasSiswaExport([$assignment->id]), new KelasSiswaImport, 'D2', 12345],
    ] as [$export, $import, $address, $expected]) {
        $file = tmpfile();
        try {
            fwrite($file, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
            $path = stream_get_meta_data($file)['uri'];
            $workbook = (new Xlsx)->load($path);
            expect($workbook->getActiveSheet()->getCell($address)->getValue())->toBe($expected);
            $workbook->disconnectWorksheets();
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::XLSX);
            expect($import->skippedRows)->toBeEmpty();
        } finally {
            fclose($file);
        }
    }

    $this->assertDatabaseCount('kelas', 1);
    $this->assertDatabaseCount('siswas', 1);
    $this->assertDatabaseCount('mapels', 1);
    $this->assertDatabaseCount('kelas_siswas', 1);
    $this->assertDatabaseHas('kelas_siswas', ['id' => $assignment->id, 'siswa_id' => $siswa->id, 'kelas_id' => $kelas->id, 'tahun_id' => $tahun->id, 'ket' => 'Penempatan uji']);
    $this->assertDatabaseHas('mapels', ['id' => $mapel->id, 'jurusan_id' => $kelas->jurusan_id, 'mapel' => $mapel->mapel]);
});

it('keeps student recap contents and employee report headings in styled xlsx files', function () {
    $student = (object) [
        'nama' => 'Siswa Uji',
        'stats' => ['Hadir' => 2, 'Sakit' => 0, 'Izin' => 0, 'Alpha' => 0, 'H' => 2, 'S' => 0, 'I' => 0],
        'details' => collect(),
        'stat_details' => [],
        'statuses' => [1 => ['code' => 'H']],
        'months' => array_fill(1, 12, ['H' => 2]),
        'total' => ['H' => 2],
    ];
    $data = collect([$student]);
    foreach ([
        [new RekapHarianExport($data, '2026-11-29', 'Kelas Uji'), 'B5', 'Siswa Uji', 'C5', '2'],
        [new RekapBulananExport($data, [1], 11, 2026, 'Kelas Uji'), 'B5', 'Siswa Uji', 'C5', 'H'],
        [new RekapTahunanExport($data, 2026, 'Kelas Uji'), 'B5', 'Siswa Uji', 'C5', '2H'],
        [new AbsensiPegawaiExport(collect(), Pegawai::factory()->make(['name' => 'Pegawai Uji']), [], 11, 2026, new Sekolah(['nama' => 'Sekolah Uji']), [11 => 'November']), 'C5', ': Pegawai Uji', 'C8', ': November 2026'],
    ] as [$export, $nameCell, $name, $valueCell, $value]) {
        $file = tmpfile();
        try {
            fwrite($file, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
            $workbook = (new Xlsx)->load(stream_get_meta_data($file)['uri']);
            $sheet = $workbook->getActiveSheet();
            expect(trim((string) $sheet->getCell($nameCell)->getValue()))->toBe($name);
            expect(trim((string) $sheet->getCell($valueCell)->getValue()))->toBe($value);
            expect($sheet->getStyle('A1')->getFont()->getBold())->toBeTrue();
            $workbook->disconnectWorksheets();
        } finally {
            fclose($file);
        }
    }
});
