<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForceDeleteDokumenRequest;
use App\Http\Requests\IndexDokumenRequest;
use App\Http\Requests\SearchDokumenOwnerRequest;
use App\Http\Requests\StoreDokumenRequest;
use App\Http\Requests\UpdateDokumenRequest;
use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Services\DokumenStorage;
use App\Services\GoogleDriveClient;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DokumenController extends Controller
{
    public function index(IndexDokumenRequest $request, GoogleDriveClient $drive): View
    {
        $filters = $request->validated();
        $query = Dokumen::with(['siswa:id,nama,nipd', 'pegawai:id,name,nuptk', 'uploader:id,name', 'deleter:id,name']);
        if ($request->boolean('trash')) {
            $query->onlyTrashed();
        }
        if ($type = $filters['owner_type'] ?? null) {
            $query->whereNotNull($type.'_id');
        }
        if ($category = $filters['kategori'] ?? null) {
            $query->where('kategori', $category);
        }
        if (filled($search = $filters['search'] ?? null)) {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('judul', 'like', '%'.$search.'%')
                    ->orWhereHas('siswa', fn (Builder $owner): Builder => $owner->where('nama', 'like', '%'.$search.'%')->orWhere('nipd', 'like', '%'.$search.'%'))
                    ->orWhereHas('pegawai', fn (Builder $owner): Builder => $owner->where('name', 'like', '%'.$search.'%')->orWhere('nuptk', 'like', '%'.$search.'%'));
            });
        }
        try {
            $configured = $drive->configured();
            $connected = $drive->connected();
        } catch (Throwable) {
            $configured = false;
            $connected = false;
        }

        return view('dokumen.index', [
            'dokumens' => $query->latest('id')->paginate(15)->withQueryString(),
            'filters' => $filters, 'categories' => Dokumen::CATEGORIES,
            'configured' => $configured, 'connected' => $connected,
        ]);
    }

    public function create(Request $request): View
    {
        $selectedOwner = null;
        $oldId = $request->old('owner_id');
        if (is_scalar($oldId) && ctype_digit((string) $oldId)) {
            $selectedOwner = $request->old('owner_type') === 'pegawai'
                ? Pegawai::find($oldId) : Siswa::find($oldId);
        }

        return view('dokumen.form', ['dokumen' => null, 'categories' => Dokumen::CATEGORIES, 'selectedOwner' => $selectedOwner]);
    }

    public function owners(SearchDokumenOwnerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $isStudent = $data['owner_type'] === 'siswa';
        $name = $isStudent ? 'nama' : 'name';
        $number = $isStudent ? 'nipd' : 'nuptk';
        $query = $isStudent ? Siswa::query() : Pegawai::query();
        $rows = $query->where(fn (Builder $query): Builder => $query
            ->where($name, 'like', '%'.$data['search'].'%')->orWhere($number, 'like', '%'.$data['search'].'%'))
            ->orderBy($name)->limit(20)->get(['id', $name, $number])
            ->map(fn ($row): array => ['id' => $row->id, 'label' => $row->{$name}.' — '.($row->{$number} ?? 'Tanpa nomor')]);

        return response()->json(['owners' => $rows])->header('Cache-Control', 'private, no-store');
    }

    public function store(StoreDokumenRequest $request, DokumenStorage $storage): RedirectResponse
    {
        try {
            $dokumen = $storage->store($request->file('file'), $request->safe()->only(['judul', 'kategori', 'owner_type', 'owner_id']), $request->user());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Unggahan dokumen gagal', ['actor_id' => $request->user()->id, 'exception_type' => $exception::class]);

            return to_route('dokumen.index')->with('error', 'Unggahan belum berhasil. Periksa koneksi Google Drive. Jika ada catatan gagal, gunakan Periksa ulang sebelum mengunggah lagi.');
        }
        Log::info('Dokumen diunggah', ['document_id' => $dokumen->id, 'actor_id' => $request->user()->id]);

        return to_route('dokumen.index')->with('success', 'Dokumen berhasil diunggah ke penyimpanan privat.');
    }

    public function edit(Dokumen $dokumen): View
    {
        Gate::authorize('update', $dokumen);

        return view('dokumen.form', ['dokumen' => $dokumen->load(['siswa:id,nama', 'pegawai:id,name']), 'categories' => Dokumen::CATEGORIES]);
    }

    public function update(UpdateDokumenRequest $request, Dokumen $dokumen): RedirectResponse
    {
        $dokumen->update($request->safe()->only(['judul', 'kategori']));

        return to_route('dokumen.index')->with('success', 'Informasi dokumen berhasil diperbarui.');
    }

    public function preview(Dokumen $dokumen, DokumenStorage $storage): Response|JsonResponse
    {
        Gate::authorize('view', $dokumen);
        $types = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        abort_unless(isset($types[$dokumen->mime_type]), 415);
        try {
            $contents = $storage->download($dokumen);
        } catch (Throwable $exception) {
            Log::warning('Pratinjau dokumen gagal', ['document_id' => $dokumen->id, 'exception_type' => $exception::class]);

            return response()->json(['message' => 'Pratinjau belum tersedia. Periksa kembali koneksi dan keutuhan berkas.'], 503);
        }
        abort_unless((new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) === $dokumen->mime_type, 415);
        $name = (Str::slug($dokumen->judul) ?: 'dokumen').'.'.$types[$dokumen->mime_type];

        return response($contents, 200, [
            'Content-Type' => $dokumen->mime_type,
            'Content-Disposition' => 'inline; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'; form-action 'none'; base-uri 'none'",
        ]);
    }

    public function download(Dokumen $dokumen, DokumenStorage $storage): StreamedResponse|RedirectResponse
    {
        Gate::authorize('view', $dokumen);
        try {
            $contents = $storage->download($dokumen);
        } catch (Throwable $exception) {
            Log::warning('Unduhan dokumen dibatalkan', ['document_id' => $dokumen->id, 'exception_type' => $exception::class]);

            return to_route('dokumen.index')->with('error', 'Dokumen belum dapat diunduh. Periksa koneksi, akses privat, dan keutuhan berkas di Google Drive.');
        }
        $ownerName = $dokumen->siswa?->nama ?? $dokumen->pegawai?->name ?? 'pemilik';
        $title = Str::limit(Str::slug($dokumen->judul) ?: 'dokumen', 90, '');
        $owner = Str::limit(Str::slug($ownerName) ?: 'pemilik', 100, '');
        $name = $title.'_'.$owner.'.'.$dokumen->extension;

        return response()->streamDownload(static function () use ($contents): void {
            echo $contents;
        }, $name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function destroy(Request $request, Dokumen $dokumen): RedirectResponse
    {
        Gate::authorize('delete', $dokumen);
        DB::transaction(function () use ($request, $dokumen): void {
            $dokumen->forceFill(['deleted_by' => $request->user()->id])->save();
            $dokumen->delete();
        });
        Log::info('Dokumen dipindahkan ke sampah', ['document_id' => $dokumen->id, 'actor_id' => $request->user()->id]);

        return to_route('dokumen.index')->with('success', 'Dokumen dipindahkan ke sampah. Berkas tetap tersimpan privat dan dapat dipulihkan.');
    }

    public function restore(Request $request, Dokumen $dokumen): RedirectResponse
    {
        Gate::authorize('restore', $dokumen);
        DB::transaction(function () use ($dokumen): void {
            $current = Dokumen::withTrashed()->whereKey($dokumen->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('restore', $current);
            $current->forceFill(['deleted_by' => null])->restore();
        });
        Log::info('Dokumen dipulihkan', ['document_id' => $dokumen->id, 'actor_id' => $request->user()->id]);

        return to_route('dokumen.index', ['trash' => 1])->with('success', 'Dokumen berhasil dipulihkan.');
    }

    public function forceDelete(ForceDeleteDokumenRequest $request, Dokumen $dokumen, DokumenStorage $storage): RedirectResponse
    {
        try {
            $storage->permanentlyDelete($dokumen);
        } catch (ValidationException|\Illuminate\Auth\Access\AuthorizationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Hapus permanen dokumen belum terkonfirmasi', ['document_id' => $dokumen->id, 'actor_id' => $request->user()->id, 'exception_type' => $exception::class]);
            $message = 'Penghapusan permanen belum dapat dikonfirmasi. Catatan tetap di Sampah. Periksa koneksi dan berkas Google Drive sebelum mencoba kembali.';

            return to_route('dokumen.index', ['trash' => 1])->with('error', $message);
        }
        Log::info('Dokumen dihapus permanen', ['document_id' => $dokumen->id, 'actor_id' => $request->user()->id]);

        return to_route('dokumen.index', ['trash' => 1])->with('success', 'Dokumen dihapus permanen dari aplikasi dan Google Drive.');
    }

    public function recover(Dokumen $dokumen, DokumenStorage $storage): RedirectResponse
    {
        Gate::authorize('viewAny', Dokumen::class);
        abort_if($dokumen->trashed() || $dokumen->status === 'ready', 409);
        try {
            $storage->recover($dokumen);
        } catch (Throwable) {
            return to_route('dokumen.index')->with('error', 'Berkas belum ditemukan atau belum lolos pemeriksaan keutuhan. Catatan tetap disimpan.');
        }

        return to_route('dokumen.index')->with('success', 'Berkas telah diverifikasi dan siap diunduh.');
    }
}
