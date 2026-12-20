<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class GoogleDriveSettings
{
    private const FILE = 'google-drive-settings.enc';

    /** @return array{account_email: string, client_id: string, client_secret: string, redirect_uri: string} */
    public function values(): array
    {
        $saved = $this->read(self::FILE);

        return [
            'account_email' => strtolower(trim((string) ($saved['account_email'] ?? config('services.google_drive.account_email')))),
            'client_id' => trim((string) ($saved['client_id'] ?? config('services.google_drive.client_id'))),
            'client_secret' => (string) ($saved['client_secret'] ?? config('services.google_drive.client_secret')),
            'redirect_uri' => (string) (config('services.google_drive.redirect_uri') ?: rtrim(config('app.url'), '/').'/integrations/google-drive/callback'),
        ];
    }

    /** @return array{account_email: string, client_id: string, has_secret: bool, redirect_uri: string} */
    public function summary(): array
    {
        $values = $this->values();

        return [
            'account_email' => $values['account_email'], 'client_id' => $values['client_id'],
            'has_secret' => filled($values['client_secret']), 'redirect_uri' => $values['redirect_uri'],
        ];
    }

    /** @param array{account_email: string, client_id: string, client_secret?: string|null} $input */
    public function save(array $input): void
    {
        Cache::lock('documents-google-connection', 120)->block(5, function () use ($input): void {
            $current = $this->values();
            $email = strtolower(trim($input['account_email']));
            $clientId = trim($input['client_id']);
            $secret = $input['client_secret'] ?? null;
            if (blank($secret)) {
                $secret = $clientId === $current['client_id'] ? $current['client_secret'] : '';
            }
            if (blank($secret)) {
                throw ValidationException::withMessages(['client_secret' => 'Isi Client Secret untuk konfigurasi ini.']);
            }

            // Akun dan aplikasi OAuth lama tetap terikat agar arsip tidak berpindah tanpa migrasi.
            $connection = $this->read('google-drive.enc');
            if (Storage::disk('document_credentials')->exists('google-drive.enc')
                && (($connection['account_email'] ?? null) !== $email
                    || ($connection['client_hash'] ?? null) !== hash('sha256', $clientId))) {
                throw ValidationException::withMessages(['account_email' => 'Koneksi arsip sudah terikat pada akun dan Client ID sebelumnya. Gunakan identitas yang sama; pemindahan arsip memerlukan bantuan administrator server.']);
            }

            $oldCheckKey = $this->checkKey();
            $disk = Storage::disk('document_credentials');
            $temporary = Str::uuid().'.tmp';
            try {
                $payload = ['account_email' => $email, 'client_id' => $clientId, 'client_secret' => $secret];
                if (! $disk->put($temporary, Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)))
                    || ! $disk->move($temporary, self::FILE)) {
                    throw new RuntimeException('Pengaturan Google Drive belum dapat disimpan.');
                }
            } finally {
                $disk->delete($temporary);
            }
            Cache::forget($oldCheckKey);
            $this->forgetCheck();
        });
    }

    /** @return array<string, mixed>|null */
    public function lastCheck(): ?array
    {
        return Cache::get($this->checkKey());
    }

    /** @param array{status: string, message: string, checked_at: string, account_email?: string} $result */
    public function rememberCheck(array $result): void
    {
        Cache::put($this->checkKey(), $result, now()->addDay());
    }

    public function forgetCheck(): void
    {
        Cache::forget($this->checkKey());
    }

    private function checkKey(): string
    {
        $values = $this->values();

        return 'documents-google-check-'.hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    private function read(string $file): array
    {
        $disk = Storage::disk('document_credentials');
        if (! $disk->exists($file)) {
            return [];
        }
        try {
            $data = json_decode(Crypt::decryptString($disk->get($file)), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($data) || $data === [] || array_is_list($data)) {
                throw new RuntimeException;
            }
            if ($file === self::FILE) {
                foreach (['account_email', 'client_id', 'client_secret'] as $key) {
                    if (! isset($data[$key]) || ! is_string($data[$key]) || blank($data[$key])) {
                        throw new RuntimeException;
                    }
                }
            }
        } catch (Throwable) {
            throw new RuntimeException('Pengaturan privat Google Drive tidak dapat dibaca. Hubungi administrator server.');
        }

        return $data;
    }
}
