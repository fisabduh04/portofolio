<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGoogleDriveSettingsRequest;
use App\Services\GoogleDriveClient;
use App\Services\GoogleDriveConnectionException;
use App\Services\GoogleDriveSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class GoogleDriveSettingsController extends Controller
{
    public function edit(Request $request, GoogleDriveSettings $settings, GoogleDriveClient $drive): Response
    {
        try {
            $data = [
                'configuration' => $settings->summary(), 'configured' => $drive->configured(),
                'connection' => $drive->connectionSummary(), 'connected' => $drive->connected(),
                'lastCheck' => $settings->lastCheck(), 'settingsError' => null,
            ];
        } catch (Throwable $exception) {
            Log::warning('Pengaturan Google Drive gagal dibaca', ['actor_id' => $request->user()->id, 'exception_type' => $exception::class]);
            $data = [
                'configuration' => null, 'configured' => false, 'connection' => null, 'connected' => false,
                'lastCheck' => null, 'settingsError' => 'Pengaturan privat belum dapat dibaca. Hubungi administrator server; jangan mengganti atau menghapus koneksi arsip.',
            ];
        }

        return response()->view('google-drive-settings', $data)->header('Cache-Control', 'no-store, private');
    }

    public function update(UpdateGoogleDriveSettingsRequest $request, GoogleDriveSettings $settings): RedirectResponse
    {
        try {
            $settings->save($request->validated());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Pengaturan Google Drive gagal disimpan', ['actor_id' => $request->user()->id, 'exception_type' => $exception::class]);

            return to_route('settings.google-drive.edit')->with('error', 'Pengaturan belum dapat disimpan. Hubungi administrator server.')
                ->withInput($request->safe()->only(['account_email', 'client_id']));
        }
        $request->session()->forget('google_drive_oauth');
        Log::info('Pengaturan Google Drive disimpan', ['actor_id' => $request->user()->id]);

        return to_route('settings.google-drive.edit')->with('success', 'Pengaturan disimpan. Hubungkan akun atau periksa koneksi sebelum menggunakan arsip.');
    }

    public function check(Request $request, GoogleDriveClient $drive, GoogleDriveSettings $settings): RedirectResponse
    {
        try {
            $account = $drive->checkConnection();
            $result = ['status' => 'ok', 'message' => 'Koneksi berhasil diperiksa. Akun sekolah dan folder arsip privat dapat diakses.', ...$account];
        } catch (GoogleDriveConnectionException $exception) {
            $result = ['status' => $exception->reason, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            $result = ['status' => 'access', 'message' => 'Arsip belum dapat diperiksa. Periksa pengaturan, akun yang terhubung, dan akses privat folder.'];
        }
        $result['checked_at'] = now()->toIso8601String();
        try {
            $settings->rememberCheck($result);
        } catch (Throwable) {
            return to_route('settings.google-drive.edit')->with('error', 'Hasil pemeriksaan belum dapat disimpan. Hubungi administrator server.');
        }
        Log::info('Pemeriksaan koneksi Google Drive', ['actor_id' => $request->user()->id, 'result' => $result['status']]);

        return to_route('settings.google-drive.edit')->with($result['status'] === 'ok' ? 'success' : 'error', $result['message']);
    }
}
