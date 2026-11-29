<?php

namespace App\Exports;

use App\Models\Jadwal;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class JadwalExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    use Exportable;

    protected $ids;

    public function __construct($ids = null)
    {
        // $ids can be an array or a comma-separated string
        if (is_string($ids)) {
            $this->ids = explode(',', $ids);
        } else {
            $this->ids = $ids;
        }
    }

    public function query(): Builder
    {
        $query = Jadwal::query()->with(['tahun', 'kelas', 'mapel', 'pegawai']);

        if (! empty($this->ids)) {
            $query->whereIn('id', $this->ids);
        }

        return $query;
    }

    public function map(mixed $jadwal): array
    {
        return [
            $jadwal->id,
            $jadwal->tahun->tahun ?? '',
            $jadwal->kelas->kelas ?? '',
            $jadwal->hari,
            $jadwal->mapel->mapel ?? '',
            $jadwal->pegawai->name ?? '',
            $jadwal->jam,
            $jadwal->mulai,
            $jadwal->akhir,
            $jadwal->ket,
            $jadwal->tahun->semester ?? '',
            $jadwal->tahun_id,
            $jadwal->kelas_id,
            $jadwal->mapel_id,
            $jadwal->pegawai_id,
        ];
    }

    public function headings(): array
    {
        return [
            'ID',
            'Tahun',
            'Kelas',
            'Hari',
            'Mapel',
            'Guru',
            'Jam',
            'Mulai',
            'Akhir',
            'Keterangan',
            'Semester',
            'Tahun ID',
            'Kelas ID',
            'Mapel ID',
            'Pegawai ID',
        ];
    }
}
