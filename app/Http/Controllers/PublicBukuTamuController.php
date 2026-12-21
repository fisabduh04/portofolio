<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBukuTamuRequest;
use App\Models\BukuTamu;
use App\Services\BukuTamuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicBukuTamuController extends Controller
{
    public function create(Request $request, BukuTamuService $service): Response
    {
        $type = $request->validate(['jenis' => ['sometimes', 'required', \Illuminate\Validation\Rule::in(array_keys(BukuTamu::TYPES))]])['jenis'] ?? 'umum';
        $visit = new BukuTamu;
        $visit->jenis = $type;

        return response()->view('buku-tamu.public', ['submissionKey' => $service->issueKey($request),
            'jenis' => $type, 'visit' => $visit, 'pegawai' => collect(), 'public' => true, 'editing' => false])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function store(StoreBukuTamuRequest $request, BukuTamuService $service): RedirectResponse
    {
        $visit = $service->store($request->validated(), null, $request->file('foto'));

        return redirect()->route('buku-tamu.public.create', $visit->jenis === 'umum' ? [] : ['jenis' => $visit->jenis])->with('receipt', $visit->reference())
            ->with('photo_warning', $visit->photo_status === 'failed')
            ->with('signature_warning', $visit->signature_status === 'failed' || $visit->guardian_signature_status === 'failed');
    }
}
