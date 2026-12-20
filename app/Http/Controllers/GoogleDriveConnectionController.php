<?php

namespace App\Http\Controllers;

use App\Services\GoogleDriveClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GoogleDriveConnectionController extends Controller
{
    public function store(Request $request, GoogleDriveClient $drive): RedirectResponse
    {
        $destination = $request->boolean('from_settings') && $request->user()->can('manage-google-drive-settings')
            ? 'settings.google-drive.edit' : 'dokumen.index';
        $state = Str::random(64);
        $verifier = Str::random(96);
        try {
            $url = $drive->authorizationUrl($state, $verifier);
        } catch (Throwable) {
            return to_route($destination)->with('error', 'Pengaturan Google Drive belum siap. Hubungi administrator server.');
        }
        $request->session()->put('google_drive_oauth', [
            'state' => $state, 'verifier' => $verifier,
            'actor_id' => $request->user()->id, 'expires_at' => now()->addMinutes(10)->timestamp,
            'return_to' => $destination,
        ]);

        return redirect()->away($url);
    }

    public function callback(Request $request, GoogleDriveClient $drive): RedirectResponse
    {
        $pending = $request->session()->pull('google_drive_oauth');
        $destination = ($pending['return_to'] ?? null) === 'settings.google-drive.edit' && $request->user()->can('manage-google-drive-settings')
            ? 'settings.google-drive.edit' : 'dokumen.index';
        $state = $request->query('state');
        abort_unless(is_array($pending) && is_string($state)
            && isset($pending['state'], $pending['verifier'], $pending['expires_at'], $pending['actor_id'])
            && hash_equals($pending['state'], $state)
            && $pending['actor_id'] === $request->user()->id
            && $pending['expires_at'] >= now()->timestamp, 419);
        $code = $request->query('code');
        if ($request->query('error') || ! is_string($code) || strlen($code) > 2048 || $code === '') {
            return to_route($destination)->with('error', 'Koneksi Google dibatalkan atau izin belum diberikan.');
        }
        try {
            $drive->connect($code, $pending['verifier']);
        } catch (Throwable $exception) {
            Log::warning('Koneksi Google Drive gagal', ['actor_id' => $request->user()->id, 'exception_type' => $exception::class]);

            return to_route($destination)->with('error', 'Google Drive belum terhubung. Gunakan akun sekolah yang sama, berikan izin berkas, dan periksa pengaturan koneksi.');
        }

        return to_route($destination)->with('success', 'Google Drive berhasil dihubungkan. Folder arsip privat siap digunakan.');
    }
}
