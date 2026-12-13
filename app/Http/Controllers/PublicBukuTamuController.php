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
        return response()->view('buku-tamu.public', ['submissionKey' => $service->issueKey($request),
            'visit' => new BukuTamu, 'pegawai' => collect(), 'public' => true, 'editing' => false])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function store(StoreBukuTamuRequest $request, BukuTamuService $service): RedirectResponse
    {
        $visit = $service->store($request->validated(), null, $request->file('foto'));

        return redirect()->route('buku-tamu.public.create')->with('receipt', $visit->reference())
            ->with('photo_warning', $visit->photo_status === 'failed')
            ->with('signature_warning', $visit->signature_status === 'failed');
    }
}
