<?php

namespace App\Services;

use App\Models\BukuTamu;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BukuTamuService
{
    public function __construct(private BukuTamuPhotoStorage $photos, private BukuTamuSignatureStorage $signatures) {}

    public function issueKey(Request $request): string
    {
        $key = (string) Str::uuid();
        $keys = array_filter($request->session()->get('buku_tamu_keys', []), fn (int $issued): bool => $issued >= now()->subHours(2)->timestamp);
        $keys[$key] = now()->timestamp;
        $request->session()->put('buku_tamu_keys', array_slice($keys, -10, null, true));

        return $key;
    }

    /** @param array<string, mixed> $data */
    public function store(array $data, ?User $actor, ?UploadedFile $file): BukuTamu
    {
        if ($actor) {
            Gate::forUser($actor)->authorize('manage-buku-tamu');
        }

        return Cache::lock('buku-tamu-submit-'.$data['submission_key'], 300)->block(3, function () use ($data, $actor, $file): BukuTamu {
            $existing = BukuTamu::where('submission_key', $data['submission_key'])->first();
            if ($existing) {
                return $existing;
            }
            $contents = $file ? $this->photos->normalize($file) : null;
            $signature = filled($data['signature'] ?? null) ? $this->signatures->render($data['signature']) : null;
            $guardianSignature = filled($data['guardian_signature'] ?? null) ? $this->signatures->render($data['guardian_signature'], 'guardian_signature') : null;
            $visit = DB::transaction(function () use ($data, $actor, $file, $signature, $guardianSignature): BukuTamu {
                $visit = new BukuTamu($this->editableData($data));
                $visit->forceFill(['jenis' => $data['jenis'], 'guardian_signature_consent_at' => $guardianSignature !== null ? now() : null,
                    'guardian_signature_status' => $guardianSignature !== null ? 'uploading' : null, 'submission_key' => $data['submission_key'], 'sumber' => $actor ? 'petugas' : 'mandiri',
                    'status' => $actor ? 'diterima' : 'menunggu', 'created_by' => $actor?->id,
                    'received_by' => $actor?->id, 'datang_at' => now(), 'diterima_at' => $actor ? now() : null,
                    'consent_at' => now(), 'photo_consent_at' => $file ? now() : null, 'photo_status' => $file ? 'uploading' : null,
                    'signature_consent_at' => $signature !== null ? now() : null, 'signature_status' => $signature !== null ? 'uploading' : null]);
                $visit->save();
                $visit->logs()->create(['user_id' => $actor?->id, 'action' => 'dibuat', 'created_at' => now()]);

                return $visit;
            });
            if ($contents !== null) {
                $this->photos->store($visit, $contents);
            }
            if ($signature !== null) {
                $this->signatures->store($visit, $signature);
            }
            if ($guardianSignature !== null) {
                $this->signatures->store($visit, $guardianSignature, true);
            }
            Log::info('Kunjungan buku tamu dicatat', ['visit_id' => $visit->public_id, 'source' => $visit->sumber, 'actor_id' => $actor?->id]);

            return $visit;
        });
    }

    /** @param array<string, mixed> $data */
    private function editableData(array $data): array
    {
        $fields = Arr::only($data, BukuTamu::EDITABLE);
        $fields['tujuan'] = $data['penerima'] === 'lainnya' ? $data['penerima_lainnya'] : BukuTamu::RECIPIENTS[$data['penerima']];
        $fields['penerima_lainnya'] = $data['penerima'] === 'lainnya' ? $data['penerima_lainnya'] : null;
        $fields['pegawai_id'] = null;

        return $fields;
    }

    /** @param array<string, mixed> $data */
    public function update(BukuTamu $visit, array $data, User $actor): void
    {
        Gate::forUser($actor)->authorize('manage-buku-tamu');
        DB::transaction(function () use ($visit, $data, $actor): void {
            $current = BukuTamu::whereKey($visit->id)->lockForUpdate()->firstOrFail();
            if ($current->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Data sudah diperbarui petugas lain. Muat ulang sebelum mengoreksi.']);
            }
            $before = $current->only(BukuTamu::EDITABLE);
            $current->fill($this->editableData($data));
            $changes = [];
            foreach (array_keys($current->getDirty()) as $field) {
                $changes[$field] = ['before' => $before[$field] ?? null, 'after' => $current->{$field}];
            }
            if ($changes !== []) {
                $current->version++;
                $current->save();
                $current->logs()->create(['user_id' => $actor->id, 'action' => 'dikoreksi', 'changes' => $changes, 'created_at' => now()]);
            }
        });
    }

    public function transition(BukuTamu $visit, User $actor, string $status): void
    {
        Gate::forUser($actor)->authorize('manage-buku-tamu');
        DB::transaction(function () use ($visit, $actor, $status): void {
            $current = BukuTamu::whereKey($visit->id)->lockForUpdate()->firstOrFail();
            if ($current->status === $status) {
                return;
            }
            $expected = $status === 'diterima' ? 'menunggu' : 'diterima';
            if ($current->status !== $expected || ! in_array($status, ['diterima', 'selesai'], true)) {
                throw ValidationException::withMessages(['status' => 'Status kunjungan sudah berubah. Muat ulang halaman.']);
            }
            $current->forceFill(['status' => $status, 'version' => $current->version + 1,
                $status === 'diterima' ? 'diterima_at' : 'keluar_at' => now(),
                $status === 'diterima' ? 'received_by' : 'completed_by' => $actor->id])->save();
            $current->logs()->create(['user_id' => $actor->id, 'action' => $status, 'created_at' => now()]);
        });
    }

    /** @param array<string, mixed> $filters */
    public function filtered(array $filters): Builder
    {
        return BukuTamu::query()->where('jenis', $filters['jenis'] ?? 'umum')->whereBetween('datang_at', [$filters['start_date'].' 00:00:00', $filters['end_date'].' 23:59:59'])
            ->when($filters['kategori'] ?? null, fn (Builder $query, string $value) => $query->where('kategori', $value))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('status', $value))
            ->when($filters['search'] ?? null, fn (Builder $query, string $value) => $query->where(fn (Builder $query) => $query
                ->where('nama', 'like', '%'.$value.'%')->orWhere('asal', 'like', '%'.$value.'%')->orWhere('tujuan', 'like', '%'.$value.'%')->orWhere('instansi', 'like', '%'.$value.'%')->orWhere('alamat', 'like', '%'.$value.'%')->orWhere('nama_wali', 'like', '%'.$value.'%')->orWhere('kelas_siswa', 'like', '%'.$value.'%')))
            ->orderByDesc('datang_at')->orderByDesc('id');
    }
}
