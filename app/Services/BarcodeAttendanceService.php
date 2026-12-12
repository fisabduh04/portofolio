<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Logbook;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BarcodeAttendanceService
{
    public function __construct(private BarcodeSecurityService $security) {}

    /** @param list<string>|null $numbers */
    public function placements(?array $numbers = null): Collection
    {
        return Siswa::query()->join('kelas_siswas', 'kelas_siswas.siswa_id', '=', 'siswas.id')
            ->join('tahuns', 'tahuns.id', '=', 'kelas_siswas.tahun_id')
            ->join('kelas', 'kelas.id', '=', 'kelas_siswas.kelas_id')
            ->where('siswas.aktif', 'Aktif')->where('tahuns.isActive', 1)
            ->where(fn (Builder $query) => $query->whereNull('kelas_siswas.ket')->orWhere('kelas_siswas.ket', 'aktif'))
            ->when($numbers !== null, fn (Builder $query) => $query->whereIn('siswas.nipd', $numbers))
            ->get(['siswas.id', 'siswas.nipd', 'siswas.nama', 'kelas_siswas.kelas_id', 'kelas_siswas.tahun_id', 'kelas.kelas'])
            ->unique(fn (Siswa $student): string => $student->id.':'.$student->kelas_id.':'.$student->tahun_id)
            ->groupBy('nipd');
    }

    /** @param list<array{local_id: string, barcode: string, device_id: string, actor_id: int, scanned_at: string, type: string}> $scans
     * @return array{synced_local_ids: list<string>, results: list<array<string, mixed>>, rejected: list<array{local_id: string, message: string}>}
     */
    public function recordBatch(User $actor, array $scans): array
    {
        $receivedAt = now();
        $valid = [];
        $rejected = [];
        foreach ($scans as $scan) {
            $nis = $this->security->verifyPayload($scan['barcode']);
            $time = Carbon::parse($scan['scanned_at'])->setTimezone(config('app.timezone'));
            if ($nis === null || ! $time->isSameDay($receivedAt) || $time->gt($receivedAt->copy()->addMinutes(2))) {
                $rejected[] = ['local_id' => $scan['local_id'], 'message' => $nis === null ? 'Tanda tangan kartu tidak sah.' : 'Waktu scan harus hari ini dan tidak boleh di masa depan.'];

                continue;
            }
            $valid[] = [...$scan, 'nis' => $nis, 'time' => $time];
        }
        $placements = $valid === [] ? collect() : $this->placements(array_values(array_unique(array_column($valid, 'nis'))));
        $eligible = [];
        foreach ($valid as $scan) {
            $matches = $placements->get($scan['nis'], collect());
            if ($matches->count() !== 1) {
                $rejected[] = ['local_id' => $scan['local_id'], 'message' => 'Siswa tidak aktif atau penempatan kelas/periode belum tunggal.'];

                continue;
            }
            $eligible[] = [...$scan, 'student' => $matches->first()];
        }
        if ($eligible === []) {
            return ['synced_local_ids' => [], 'results' => [], 'rejected' => $rejected];
        }

        return DB::transaction(function () use ($actor, $eligible, $rejected, $receivedAt): array {
            $classIds = collect($eligible)->pluck('student.kelas_id')->unique()->sort()->values()->all();
            // Semua metode mengambil kunci kelas yang sama; urutan tetap mengurangi deadlock antar-HP.
            Kelas::whereKey($classIds)->orderBy('id')->lockForUpdate()->get(['id']);
            $schedules = Jadwal::whereIn('kelas_id', $classIds)->whereHas('tahun', fn (Builder $query) => $query->aktif())
                ->where('hari', $receivedAt->copy()->locale('id')->isoFormat('dddd'))->orderBy('mulai')->orderBy('id')->get()
                ->groupBy(fn (Jadwal $schedule): string => $schedule->kelas_id.':'.$schedule->tahun_id);
            $logs = Logbook::with('jadwal:id,tahun_id')->whereIn('kelas_id', $classIds)->where('tanggal', $receivedAt->toDateString())
                ->whereIn('kategori', ['piket_masuk', 'piket_pulang'])->get()
                ->groupBy(fn (Logbook $log): string => $log->kelas_id.':'.$log->kategori);
            $rows = [];
            $accepted = [];
            $now = $receivedAt;
            foreach ($eligible as $scan) {
                $student = $scan['student'];
                $schedule = $schedules->get($student->kelas_id.':'.$student->tahun_id)?->first();
                $category = 'piket_'.$scan['type'];
                $identity = $student->kelas_id.':'.$category;
                $matches = $logs->get($identity, collect());
                if (! $schedule || $matches->count() > 1 || ($matches->isNotEmpty() && (int) $matches->first()->jadwal?->tahun_id !== (int) $student->tahun_id)) {
                    $rejected[] = ['local_id' => $scan['local_id'], 'message' => 'Jadwal/logbook kelas hari ini belum sesuai. Hubungi operator.'];

                    continue;
                }
                if ($matches->isEmpty()) {
                    $log = Logbook::create([
                        'tanggal' => $now->toDateString(), 'kategori' => $category, 'kelas_id' => $student->kelas_id,
                        'jadwal_id' => $schedule->id, 'pegawai_id' => $actor->pegawai_id,
                        'materi' => $scan['type'] === 'masuk' ? 'Absensi Masuk' : 'Absensi Pulang',
                    ]);
                    $log->setRelation('jadwal', $schedule);
                    $logs->put($identity, collect([$log]));
                } else {
                    $log = $matches->first();
                }
                $rows[] = [
                    'logbook_id' => $log->id, 'siswa_id' => $student->id, 'status' => 'Hadir',
                    'keterangan' => 'Presensi barcode '.$scan['time']->format('H:i:s'), 'scan_method' => 'barcode',
                    'scanner_device' => $scan['device_id'], 'scanner_user_id' => $actor->id, 'scanned_at' => $scan['time'],
                    'created_at' => $now, 'updated_at' => $now,
                ];
                $accepted[] = [...$scan, 'logbook_id' => $log->id];
            }
            if ($rows === []) {
                return ['synced_local_ids' => [], 'results' => [], 'rejected' => $rejected];
            }
            $before = Absensi::whereIn('logbook_id', array_column($rows, 'logbook_id'))->whereIn('siswa_id', array_column($rows, 'siswa_id'))
                ->get()->keyBy(fn (Absensi $entry): string => $entry->logbook_id.':'.$entry->siswa_id);
            Absensi::insertOrIgnore($rows);
            $saved = Absensi::whereIn('logbook_id', array_column($rows, 'logbook_id'))->whereIn('siswa_id', array_column($rows, 'siswa_id'))
                ->get()->keyBy(fn (Absensi $entry): string => $entry->logbook_id.':'.$entry->siswa_id);
            $results = [];
            foreach ($accepted as $scan) {
                $key = $scan['logbook_id'].':'.$scan['student']->id;
                $entry = $saved->get($key);
                if (! $entry) {
                    throw new RuntimeException('Penyimpanan batch belum lengkap. Antrean harus dicoba kembali.');
                }
                $results[] = [
                    'local_id' => $scan['local_id'], 'student' => $scan['student']->nama,
                    'kelas' => $scan['student']->kelas,
                    'status' => $entry->status, 'method' => $entry->scanMethodLabel(),
                    'already_recorded' => $before->has($key),
                ];
                $before->put($key, $entry);
            }

            return ['synced_local_ids' => array_column($results, 'local_id'), 'results' => $results, 'rejected' => $rejected];
        }, 3);
    }
}
