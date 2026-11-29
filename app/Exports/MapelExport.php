<?php

namespace App\Exports;

use App\Models\Mapel;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MapelExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    /**
     * @return \Illuminate\Support\Collection
     */
    protected $ids;

    public function __construct($ids = null)
    {
        $this->ids = $ids;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function query(): Builder
    {
        $query = mapel::query()->with('jurusan');

        if (! empty($this->ids)) {
            $query->whereIn('id', $this->ids);
        }

        return $query;
    }

    public function map(mixed $mapel): array
    {
        return [
            $mapel->kode,
            $mapel->mapel,
            $mapel->jurusan->jurusan ?? '',
            $mapel->ket ?? '',
        ];
    }

    public function headings(): array
    {
        return [
            'Kode',
            'mata_pelajaran',
            'jurusan',
            'keterangan',
        ];
    }
}
