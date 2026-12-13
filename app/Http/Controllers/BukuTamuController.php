<?php

namespace App\Http\Controllers;

use App\Exports\BukuTamuExport;
use App\Http\Requests\IndexBukuTamuRequest;
use App\Http\Requests\StoreBukuTamuRequest;
use App\Http\Requests\UpdateBukuTamuRequest;
use App\Models\BukuTamu;
use App\Models\Pegawai;
use App\Services\BukuTamuPhotoStorage;
use App\Services\BukuTamuService;
use App\Services\BukuTamuSignatureStorage;
use App\Services\GoogleDriveClient;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BukuTamuController extends Controller
{
    public function index(IndexBukuTamuRequest $request, BukuTamuService $service, GoogleDriveClient $drive): Response
    {
        $filters = $request->validated();

        return $this->page('index', ['visits' => $service->filtered($filters)->with('creator:id,name')->paginate(20)->withQueryString(),
            'filters' => $filters, 'todayCount' => BukuTamu::whereDate('datang_at', today())->count(),
            'waitingCount' => BukuTamu::where('status', 'menunggu')->count(),
            'activeCount' => BukuTamu::where('status', 'diterima')->count(), 'driveConnected' => $drive->connected()]);
    }

    public function create(Request $request, BukuTamuService $service): Response
    {
        return $this->page('form', [...$this->formData(new BukuTamu), 'submissionKey' => $service->issueKey($request), 'editing' => false]);
    }

    public function store(StoreBukuTamuRequest $request, BukuTamuService $service): RedirectResponse
    {
        $visit = $service->store($request->validated(), $request->user(), $request->file('foto'));

        return redirect()->route('buku-tamu.show', $visit)->with('success', $visit->photo_status === 'failed' || $visit->signature_status === 'failed'
            ? 'Kunjungan tersimpan. Sebagian dokumentasi gagal diunggah; periksa statusnya pada halaman ini.' : 'Kunjungan berhasil dicatat.');
    }

    public function show(BukuTamu $bukuTamu): Response
    {
        $bukuTamu->load(['creator:id,name', 'receiver:id,name', 'completer:id,name']);

        return $this->page('show', ['visit' => $bukuTamu, 'logs' => $bukuTamu->logs()->with('user:id,name')->paginate(15)]);
    }

    public function edit(BukuTamu $bukuTamu): Response
    {
        return $this->page('form', [...$this->formData($bukuTamu), 'editing' => true]);
    }

    public function update(UpdateBukuTamuRequest $request, BukuTamu $bukuTamu, BukuTamuService $service): RedirectResponse
    {
        $service->update($bukuTamu, $request->validated(), $request->user());

        return redirect()->route('buku-tamu.show', $bukuTamu)->with('success', 'Koreksi tersimpan dalam riwayat kunjungan.');
    }

    public function receive(Request $request, BukuTamu $bukuTamu, BukuTamuService $service): RedirectResponse
    {
        $service->transition($bukuTamu, $request->user(), 'diterima');

        return back()->with('success', 'Kedatangan tamu sudah diperiksa dan diterima petugas.');
    }

    public function complete(Request $request, BukuTamu $bukuTamu, BukuTamuService $service): RedirectResponse
    {
        $service->transition($bukuTamu, $request->user(), 'selesai');

        return back()->with('success', 'Kunjungan selesai. Jam keluar dicatat otomatis.');
    }

    public function photo(BukuTamu $bukuTamu, BukuTamuPhotoStorage $photos): Response
    {
        abort_unless($bukuTamu->photo_status === 'ready', 404);
        try {
            $contents = $photos->download($bukuTamu);
        } catch (RuntimeException) {
            abort(503, 'Dokumentasi foto belum dapat diambil dari Drive. Coba lagi nanti.');
        }

        return response($contents)->header('Content-Type', 'image/jpeg')
            ->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Disposition', 'inline; filename="dokumentasi-kunjungan.jpg"');
    }

    public function addPhoto(Request $request, BukuTamu $bukuTamu, BukuTamuPhotoStorage $photos): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'photo_consent' => ['required', 'accepted'],
        ], ['foto.*' => 'Pilih foto JPG, PNG atau WebP, maksimal 2 MB dan 2048 × 2048 piksel.',
            'photo_consent.*' => 'Pastikan tamu menyetujui dokumentasi foto.']);
        Cache::lock('buku-tamu-photo-'.$bukuTamu->id, 300)->block(3, function () use ($bukuTamu, $photos, $request): void {
            $bukuTamu->refresh();
            if ($bukuTamu->photo_file_id || $bukuTamu->photo_status === 'uploading') {
                throw ValidationException::withMessages(['foto' => 'Foto sudah terhubung atau sedang diunggah. Periksa foto yang ada; jangan menimpa unggahan yang belum jelas.']);
            }
            $contents = $photos->normalize($request->file('foto'));
            $bukuTamu->forceFill(['photo_consent_at' => now(), 'photo_status' => 'uploading'])->save();
            $photos->store($bukuTamu, $contents);
            $bukuTamu->logs()->create(['user_id' => $request->user()->id,
                'action' => $bukuTamu->photo_status === 'ready' ? 'foto_diunggah' : 'foto_gagal', 'created_at' => now()]);
        });

        return back()->with($bukuTamu->photo_status === 'ready' ? 'success' : 'error',
            $bukuTamu->photo_status === 'ready' ? 'Foto dokumentasi tersimpan privat di Drive.' : 'Kunjungan tetap tersimpan, tetapi foto belum dapat diunggah. Periksa koneksi Drive.');
    }

    public function recoverPhoto(Request $request, BukuTamu $bukuTamu, BukuTamuPhotoStorage $photos): RedirectResponse
    {
        try {
            $photos->download($bukuTamu);
        } catch (RuntimeException) {
            return back()->with('error', 'Foto belum dapat diverifikasi. Catatan kunjungan tetap tersimpan; periksa koneksi atau berkas Drive.');
        }
        DB::transaction(function () use ($bukuTamu, $request): void {
            $visit = BukuTamu::whereKey($bukuTamu->id)->lockForUpdate()->firstOrFail();
            if ($visit->photo_status !== 'ready') {
                $visit->forceFill(['photo_status' => 'ready'])->save();
                $visit->logs()->create(['user_id' => $request->user()->id, 'action' => 'foto_diverifikasi', 'created_at' => now()]);
            }
        });

        return back()->with('success', 'Foto di Drive telah diverifikasi dan tersedia kembali.');
    }

    public function signature(BukuTamu $bukuTamu, BukuTamuSignatureStorage $signatures): Response
    {
        abort_unless($bukuTamu->signature_status === 'ready', 404);
        try {
            $contents = $signatures->download($bukuTamu);
        } catch (RuntimeException) {
            abort(503, 'Dokumentasi tanda tangan belum dapat diambil dari Drive. Coba lagi nanti.');
        }

        return response($contents)->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff')
            ->header('Content-Disposition', 'inline; filename="tanda-tangan-kunjungan.png"');
    }

    public function recoverSignature(Request $request, BukuTamu $bukuTamu, BukuTamuSignatureStorage $signatures): RedirectResponse
    {
        try {
            $signatures->download($bukuTamu);
        } catch (RuntimeException) {
            return back()->with('error', 'Tanda tangan belum dapat diverifikasi. Catatan kunjungan tetap tersimpan; periksa koneksi atau berkas Drive.');
        }
        DB::transaction(function () use ($bukuTamu, $request): void {
            $visit = BukuTamu::whereKey($bukuTamu->id)->lockForUpdate()->firstOrFail();
            if ($visit->signature_status !== 'ready') {
                $visit->forceFill(['signature_status' => 'ready'])->save();
                $visit->logs()->create(['user_id' => $request->user()->id, 'action' => 'tanda_tangan_diverifikasi', 'created_at' => now()]);
            }
        });

        return back()->with('success', 'Tanda tangan di Drive telah diverifikasi dan tersedia kembali.');
    }

    public function qr(): Response
    {
        $url = route('buku-tamu.public.create');
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd));

        return $this->page('qr', ['url' => $url, 'qr' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($url))]);
    }

    public function export(IndexBukuTamuRequest $request, BukuTamuService $service): Response|BinaryFileResponse
    {
        $query = $service->filtered($request->validated());
        if ((clone $query)->count() > 5000) {
            throw ValidationException::withMessages(['export' => 'Maksimal 5.000 kunjungan per ekspor. Persempit rentang tanggal atau filter.']);
        }
        $visits = $query->get();
        if ($request->input('format') === 'print') {
            return $this->page('print', ['visits' => $visits, 'filters' => $request->validated()]);
        }

        $response = Excel::download(new BukuTamuExport($visits), 'buku-tamu-'.now()->format('Y-m-d').'.xlsx');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @return array<string, mixed> */
    private function formData(BukuTamu $visit): array
    {
        return ['visit' => $visit, 'public' => false,
            'pegawai' => Pegawai::whereRaw('LOWER(TRIM(aktif)) = ?', ['aktif'])->orderBy('name')->get(['id', 'name'])];
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data): Response
    {
        return response()->view('buku-tamu.'.$view, $data)
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
