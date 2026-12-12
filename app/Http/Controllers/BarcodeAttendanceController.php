<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBarcodeBatchRequest;
use App\Services\BarcodeAttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BarcodeAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeScanner($request);
        $data = $request->validate(['type' => ['sometimes', 'in:masuk,pulang']]);

        return view('absensi.barcode', ['type' => $data['type'] ?? 'masuk', 'date' => now()->toDateString()]);
    }

    public function students(Request $request, BarcodeAttendanceService $attendance): JsonResponse|\Illuminate\Http\Response
    {
        $this->authorizeScanner($request);
        $students = Cache::remember('barcode-roster-v1:'.now()->toDateString(), 60, fn (): array => $attendance->placements()
            ->filter(fn ($placements) => $placements->count() === 1)
            ->map(fn ($placements): array => ['nis' => $placements->first()->nipd, 'nama' => $placements->first()->nama, 'kelas' => $placements->first()->kelas])
            ->values()->all());
        $etag = '"'.hash('sha256', json_encode($students, JSON_THROW_ON_ERROR)).'"';
        $headers = ['ETag' => $etag, 'Cache-Control' => 'private, no-cache'];
        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, $headers);
        }

        return response()->json(['version' => $etag, 'students' => $students], 200, $headers);
    }

    public function storeBatch(StoreBarcodeBatchRequest $request, BarcodeAttendanceService $attendance): JsonResponse
    {
        return response()->json($attendance->recordBatch($request->user(), $request->validated('scans')))
            ->header('Cache-Control', 'no-store');
    }

    private function authorizeScanner(Request $request): void
    {
        abort_unless($request->user()->is_active && $request->user()->pegawai_id && $request->user()->isPiketToday(), 403, 'Pemindaian hanya untuk petugas piket hari ini dengan akun pegawai aktif.');
    }
}
