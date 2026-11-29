<?php

namespace App\Exports;

use App\Models\Kelas;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class KelasExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    /**
     * @return Builder<Kelas>
     */
    public function query(): Builder
    {
        return kelas::query();
    }

    public function map(mixed $kelas): array
    {
        return [
            $kelas->id,
            $kelas->kelas,
            $kelas->jurusan->jurusan,
            $kelas->ket,
        ];
    }

    public function headings(): array
    {
        return [
            'id',
            'kelas',
            'jurusan',
            'keterangan',
        ];
    }
}
