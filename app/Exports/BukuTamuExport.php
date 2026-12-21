<?php

namespace App\Exports;

use App\Models\BukuTamu;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class BukuTamuExport extends DefaultValueBinder implements FromCollection, WithCustomValueBinder, WithHeadings, WithMapping
{
    public function __construct(private Collection $visits) {}

    public function collection(): Collection
    {
        return $this->visits;
    }

    public function headings(): array
    {
        return ['Kode', 'Nama', 'Kategori', 'Telepon', 'Asal', 'Tujuan', 'Keperluan', 'Jumlah', 'Sumber', 'Status', 'Datang', 'Diterima', 'Keluar', 'Jenis buku tamu', 'Nama instansi', 'Alamat', 'Nama wali siswa', 'Kelas siswa'];
    }

    /** @param BukuTamu $row @return list<string|int|null> */
    public function map(mixed $row): array
    {
        return [$row->reference(), $row->nama, BukuTamu::CATEGORIES[$row->kategori], $row->telepon, $row->asal,
            $row->tujuan, $row->keperluan, $row->jumlah_orang, $row->sumber, BukuTamu::STATUSES[$row->status],
            $row->datang_at->format('Y-m-d H:i:s'), $row->diterima_at?->format('Y-m-d H:i:s'), $row->keluar_at?->format('Y-m-d H:i:s'), BukuTamu::TYPES[$row->jenis], $row->instansi, $row->alamat, $row->nama_wali, $row->kelas_siswa];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        // Semua masukan tamu adalah teks, termasuk awalan =/+/-/@ agar tidak menjadi formula spreadsheet.
        $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

        return true;
    }
}
