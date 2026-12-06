<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForceDeleteDokumenRequest;
use App\Http\Requests\IndexPegawaiDokumenRequest;
use App\Http\Requests\StorePegawaiDokumenRequest;
use App\Http\Requests\UpdatePegawaiDokumenRequest;
use App\Models\Dokumen;
use App\Models\Pegawai;
use App\Services\DokumenStorage;
use App\Services\GoogleDriveClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class PegawaiDokumenController extends Controller
{
    public function index(IndexPegawaiDokumenRequest $request, Pegawai $pegawai, GoogleDriveClient $drive): JsonResponse
    {
        return $this->listing($pegawai, $drive, $request->boolean('trash'));
    }

    public function store(StorePegawaiDokumenRequest $request, Pegawai $pegawai, DokumenStorage $storage, GoogleDriveClient $drive): JsonResponse
    {
        try {
            $document = $storage->store($request->file('file'), [
                ...$request->documentMetadata(), 'owner_type' => 'pegawai', 'owner_id' => $pegawai->id,
            ], $request->user());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Unggahan dokumen pegawai belum selesai', ['pegawai_id' => $pegawai->id, 'actor_id' => $request->user()->id, 'exception_type' => $exception::class]);

            return response()->json(['message' => 'Unggahan belum berhasil. Periksa koneksi Google Drive, lalu muat ulang daftar untuk memeriksa catatan unggahan sebelum mengirim ulang.'], 503);
        }
        Log::info('Dokumen pegawai diunggah', ['document_id' => $document->id, 'actor_id' => $request->user()->id]);

        return $this->listing($pegawai, $drive, message: 'Dokumen berhasil diunggah.');
    }

    public function update(UpdatePegawaiDokumenRequest $request, Pegawai $pegawai, Dokumen $document, GoogleDriveClient $drive): JsonResponse
    {
        $document->update($request->documentMetadata());

        return $this->listing($pegawai, $drive, message: 'Nama dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Pegawai $pegawai, Dokumen $document, GoogleDriveClient $drive): JsonResponse
    {
        Gate::authorize('delete', $document);
        DB::transaction(function () use ($request, $document): void {
            $document->forceFill(['deleted_by' => $request->user()->id])->save();
            $document->delete();
        });
        Log::info('Dokumen pegawai dipindahkan ke sampah', ['document_id' => $document->id, 'actor_id' => $request->user()->id]);

        return $this->listing($pegawai, $drive, message: 'Dokumen dipindahkan ke sampah dan masih dapat dipulihkan.');
    }

    public function restore(Request $request, Pegawai $pegawai, Dokumen $document, GoogleDriveClient $drive): JsonResponse
    {
        Gate::authorize('restore', $document);
        DB::transaction(function () use ($document): void {
            $current = Dokumen::withTrashed()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('restore', $current);
            $current->forceFill(['deleted_by' => null])->restore();
        });
        Log::info('Dokumen pegawai dipulihkan', ['document_id' => $document->id, 'actor_id' => $request->user()->id]);

        return $this->listing($pegawai, $drive, message: 'Dokumen berhasil dipulihkan.');
    }

    public function forceDelete(ForceDeleteDokumenRequest $request, Pegawai $pegawai, Dokumen $document, DokumenStorage $storage, GoogleDriveClient $drive): JsonResponse
    {
        try {
            $storage->permanentlyDelete($document);
        } catch (ValidationException|\Illuminate\Auth\Access\AuthorizationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Hapus permanen dokumen belum terkonfirmasi', ['document_id' => $document->id, 'actor_id' => $request->user()->id, 'exception_type' => $exception::class]);
            $message = 'Penghapusan permanen belum dapat dikonfirmasi. Catatan tetap di Sampah. Periksa koneksi dan berkas Google Drive sebelum mencoba kembali.';

            return response()->json(['message' => $message], 503);
        }
        Log::info('Dokumen dihapus permanen', ['document_id' => $document->id, 'actor_id' => $request->user()->id]);

        return $this->listing($pegawai, $drive, trash: true, message: 'Dokumen dihapus permanen dari aplikasi dan Google Drive.');
    }

    public function recover(Pegawai $pegawai, Dokumen $document, DokumenStorage $storage, GoogleDriveClient $drive): JsonResponse
    {
        abort_if($document->status === 'ready', 409);
        try {
            $storage->recover($document);
        } catch (Throwable) {
            return response()->json(['message' => 'Berkas belum dapat diverifikasi. Periksa koneksi dan keutuhan berkas di Google Drive.'], 503);
        }

        return $this->listing($pegawai, $drive, message: 'Dokumen telah diverifikasi dan siap diunduh.');
    }

    public function preview(Pegawai $pegawai, Dokumen $document): RedirectResponse
    {
        Gate::authorize('view', $document);

        return to_route('dokumen.preview', $document);
    }

    public function download(Pegawai $pegawai, Dokumen $document): RedirectResponse
    {
        Gate::authorize('view', $document);

        return to_route('dokumen.download', $document);
    }

    private function listing(Pegawai $pegawai, GoogleDriveClient $drive, bool $trash = false, ?string $message = null): JsonResponse
    {
        $available = Schema::hasTable('dokumens');
        $connected = false;
        if ($available) {
            $query = $pegawai->documents()->with(['uploader:id,name', 'deleter:id,name'])->latest('id');
            if ($trash) {
                $query->onlyTrashed();
            }
            $documents = $query->paginate(10);
            try {
                $connected = $drive->connected();
            } catch (Throwable) {
                $connected = false;
            }
        } else {
            // Tabel belum disiapkan: tampilkan keadaan belum tersedia, bukan daftar kosong yang menyesatkan.
            $documents = new LengthAwarePaginator([], 0, 10);
        }
        $documents->withPath(route('pegawai.dokumen.index', $pegawai))->appends(['trash' => $trash ? 1 : 0]);

        return response()->json([
            'message' => $message,
            'available' => $available,
            'connected' => $connected,
            'html' => view('dokumen.employee-list', [
                'pegawai' => $pegawai, 'documents' => $documents, 'trash' => $trash,
                'names' => Dokumen::EMPLOYEE_NAMES, 'connected' => $connected, 'available' => $available,
            ])->render(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
