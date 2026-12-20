<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleDriveClient
{
    public const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    private const API = 'https://www.googleapis.com/drive/v3/';

    private const CONNECTION = 'google-drive.enc';

    public function __construct(private GoogleDriveSettings $settings) {}

    public function redirectUri(): string
    {
        return $this->settings->values()['redirect_uri'];
    }

    public function configured(): bool
    {
        $settings = $this->settings->values();

        return filled($settings['client_id']) && filled($settings['client_secret'])
            && filter_var($settings['account_email'], FILTER_VALIDATE_EMAIL) !== false;
    }

    public function connected(): bool
    {
        $connection = $this->connection();
        $settings = $this->settings->values();

        return $this->configured()
            && ($connection['client_hash'] ?? null) === hash('sha256', $settings['client_id'])
            && ($connection['account_email'] ?? null) === $settings['account_email']
            && filled($connection['refresh_token'] ?? null);
    }

    /** @return array{saved: bool, account_email: string|null} */
    public function connectionSummary(): array
    {
        $connection = $this->connection();

        return ['saved' => $connection !== [], 'account_email' => $connection['account_email'] ?? null];
    }

    /** @return array{account_email: string} */
    public function checkConnection(): array
    {
        if (! $this->connected()) {
            throw new GoogleDriveConnectionException('configuration');
        }
        $connection = $this->connection();
        $user = $this->request('GET', 'about', ['fields' => 'user(permissionId,emailAddress)'])->json('user');
        if (! is_array($user) || ($user['permissionId'] ?? null) !== $connection['account_id']
            || strtolower(trim((string) ($user['emailAddress'] ?? ''))) !== $connection['account_email']) {
            throw new GoogleDriveConnectionException('account');
        }
        $this->verifyPrivate($connection['folder_id'], $connection['account_id'], folder: true);

        return ['account_email' => $connection['account_email']];
    }

    public function authorizationUrl(string $state, string $verifier): string
    {
        if (! $this->configured()) {
            throw new RuntimeException('Kredensial Google Drive belum diatur oleh administrator server.');
        }
        $uri = $this->redirectUri();
        if (parse_url($uri, PHP_URL_SCHEME) !== 'https' && ! in_array(parse_url($uri, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
            throw new RuntimeException('Alamat callback Google harus memakai HTTPS.');
        }

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $this->settings->values()['client_id'],
            'redirect_uri' => $uri,
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent select_account',
            'login_hint' => $this->settings->values()['account_email'],
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function connect(string $code, string $verifier): void
    {
        Cache::lock('documents-google-connection', 120)->block(5, function () use ($code, $verifier): void {
            $old = $this->connection();
            $tokens = $this->token([
                'code' => $code, 'code_verifier' => $verifier,
                'redirect_uri' => $this->redirectUri(), 'grant_type' => 'authorization_code',
            ]);
            $scopes = explode(' ', (string) ($tokens['scope'] ?? ''));
            if (! in_array(self::SCOPE, $scopes, true) || empty($tokens['refresh_token'])) {
                throw new RuntimeException('Izin berkas atau izin akses berkelanjutan belum diberikan. Hubungkan ulang Google Drive.');
            }
            $about = $this->request('GET', 'about', ['fields' => 'user(permissionId,emailAddress)'], token: $tokens['access_token'])->json();
            $accountEmail = $about['user']['emailAddress'] ?? null;
            if (! is_string($accountEmail) || strtolower(trim($accountEmail)) !== $this->settings->values()['account_email']) {
                throw new RuntimeException('Akun Google berbeda dari akun sekolah yang ditetapkan.');
            }
            $accountId = $about['user']['permissionId'] ?? null;
            if (! is_string($accountId) || $accountId === '') {
                throw new RuntimeException('Identitas pemilik Drive tidak dapat diverifikasi.');
            }
            if (isset($old['account_id']) && $old['account_id'] !== $accountId) {
                throw new RuntimeException('Gunakan akun Google yang sama dengan koneksi sebelumnya agar arsip tetap dapat diakses.');
            }

            $folderId = $old['folder_id'] ?? null;
            if (! $folderId) {
                $folder = $this->request('POST', 'files', [
                    'name' => 'Arsip Dokumen Sekolah',
                    'mimeType' => 'application/vnd.google-apps.folder',
                ], token: $tokens['access_token'])->json();
                $folderId = $folder['id'] ?? null;
            }
            if (! is_string($folderId)) {
                throw new RuntimeException('Folder privat Google Drive belum dapat dibuat.');
            }
            $this->verifyPrivate($folderId, $accountId, $tokens['access_token'], true);
            $this->save([
                'client_hash' => hash('sha256', $this->settings->values()['client_id']),
                'account_id' => $accountId, 'folder_id' => $folderId,
                'account_email' => strtolower(trim($accountEmail)),
                'refresh_token' => $tokens['refresh_token'], 'access_token' => $tokens['access_token'],
                'expires_at' => now()->timestamp + (int) ($tokens['expires_in'] ?? 3600),
            ]);
            $this->settings->forgetCheck();
        });
    }

    public function generateId(): string
    {
        $id = $this->request('GET', 'files/generateIds', ['count' => 1, 'space' => 'drive', 'type' => 'files'])->json('ids.0');
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{1,255}$/', $id)) {
            throw new RuntimeException('Identitas berkas Google Drive tidak tersedia.');
        }

        return $id;
    }

    public function uploadForOwner(string $id, string $name, string $mime, string $contents, string $ownerType, int $ownerId, string $folderName): void
    {
        if (! in_array($ownerType, ['siswa', 'pegawai'], true) || $ownerId < 1) {
            throw new RuntimeException('Identitas pemilik arsip tidak valid.');
        }
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive dahulu.');
        }
        $connection = $this->connection();
        $root = $this->safeId($connection['folder_id']);
        $this->verifyPrivate($root, $connection['account_id'], folder: true);
        $group = $this->archiveFolder($root, ucfirst($ownerType), $ownerType, $connection['account_id']);

        Cache::lock('documents-owner-upload-'.hash('sha256', $group.':'.$ownerId), 300)->block(5, function () use ($group, $folderName, $ownerType, $ownerId, $connection, $id, $name, $mime, $contents): void {
            $folder = $this->archiveFolder($group, $folderName, $ownerType.':'.$ownerId, $connection['account_id']);
            $matches = $this->request('GET', 'files', [
                'q' => "'".$folder."' in parents and trashed = false and name = '".$this->queryValue($name)."'",
                'spaces' => 'drive', 'pageSize' => 1, 'fields' => 'files(id)',
            ])->json('files');
            if (! is_array($matches)) {
                throw new RuntimeException('Nama berkas arsip belum dapat diperiksa.');
            }
            if ($matches !== []) {
                $extension = pathinfo($name, PATHINFO_EXTENSION);
                $name = pathinfo($name, PATHINFO_FILENAME).'_'.now()->format('Ymd-His').'_'.substr(hash('sha256', $id), 0, 10).'.'.$extension;
            }
            $this->upload($id, $name, $mime, $contents, $folder);
        });
    }

    public function uploadGuestPhoto(string $id, string $name, string $contents): void
    {
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive dahulu.');
        }
        $connection = $this->connection();
        $root = $this->safeId($connection['folder_id']);
        $this->verifyPrivate($root, $connection['account_id'], folder: true);
        $folder = $this->archiveFolder($root, 'Buku Tamu Sekolah', 'buku-tamu', $connection['account_id']);
        $this->upload($id, $name, 'image/jpeg', $contents, $folder);
    }

    public function uploadGuestSignature(string $id, string $name, string $contents): void
    {
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive dahulu.');
        }
        $connection = $this->connection();
        $root = $this->safeId($connection['folder_id']);
        $this->verifyPrivate($root, $connection['account_id'], folder: true);
        $group = $this->archiveFolder($root, 'Buku Tamu Sekolah', 'buku-tamu', $connection['account_id']);
        $folder = $this->archiveFolder($group, 'Tanda Tangan', 'buku-tamu-signatures', $connection['account_id']);
        $this->upload($id, $name, 'image/png', $contents, $folder);
    }

    private function queryValue(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }

    private function archiveFolder(string $parent, string $name, string $key, string $accountId): string
    {
        return Cache::lock('documents-drive-folder-'.hash('sha256', $parent.':'.$key), 120)->block(5, function () use ($parent, $name, $key, $accountId): string {
            // Penanda tetap di Drive menjaga folder yang sama ketika nama atau nomor pemilik diperbaiki.
            $result = $this->request('GET', 'files', [
                'q' => "'".$this->safeId($parent)."' in parents and trashed = false and mimeType = 'application/vnd.google-apps.folder' and appProperties has { key='archive_key' and value='".$this->queryValue($key)."' }",
                'spaces' => 'drive', 'pageSize' => 2, 'fields' => 'nextPageToken,files(id,name)',
            ])->json();
            $folders = $result['files'] ?? null;
            if (! is_array($folders) || count($folders) > 1 || ! empty($result['nextPageToken'])) {
                throw new RuntimeException('Folder arsip tidak dapat ditentukan secara aman. Periksa duplikasi folder.');
            }
            if ($folders === []) {
                $folder = $this->request('POST', 'files', [
                    'name' => $name, 'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => [$parent], 'appProperties' => ['archive_key' => $key],
                ])->json();
            } else {
                $folder = $folders[0];
            }
            $id = $this->safeId((string) ($folder['id'] ?? ''));
            $this->verifyPrivate($id, $accountId, folder: true);
            if ($folders !== [] && ($folder['name'] ?? null) !== $name) {
                $this->request('PATCH', 'files/'.$id, ['name' => $name]);
            }

            return $id;
        });
    }

    public function upload(string $id, string $name, string $mime, string $contents, ?string $folderId = null): void
    {
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive dahulu.');
        }
        $connection = $this->connection();
        $this->verifyPrivate($connection['folder_id'], $connection['account_id'], folder: true);
        $boundary = 'document_'.Str::random(32);
        $metadata = json_encode([
            'id' => $id, 'name' => $name, 'parents' => [$folderId ?? $connection['folder_id']],
            'mimeType' => $mime,
        ], JSON_THROW_ON_ERROR);
        $body = '--'.$boundary."\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n".$metadata
            ."\r\n--".$boundary."\r\nContent-Type: ".$mime."\r\n\r\n".$contents."\r\n--".$boundary."--\r\n";
        $response = $this->request('POST', 'upload', ['uploadType' => 'multipart', 'fields' => 'id'], $body, 'multipart/related; boundary='.$boundary);
        if ($response->json('id') !== $id) {
            throw new RuntimeException('Hasil unggahan Google Drive tidak sesuai.');
        }
        $this->verifyPrivate($id, $connection['account_id']);
    }

    public function download(string $id, int $size, string $checksum): string
    {
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive dahulu.');
        }
        $connection = $this->connection();
        $this->verifyPrivate($connection['folder_id'], $connection['account_id'], folder: true);
        $this->verifyPrivate($id, $connection['account_id']);
        $response = $this->request('GET', 'files/'.$this->safeId($id), ['alt' => 'media'], stream: true);
        $stream = $response->toPsrResponse()->getBody();
        $contents = '';
        try {
            while (! $stream->eof()) {
                $contents .= $stream->read(8192);
                if (strlen($contents) > 5 * 1024 * 1024) {
                    throw new RuntimeException('Ukuran berkas di Drive berbeda dari arsip aplikasi.');
                }
            }
        } finally {
            $stream->close();
        }
        if (strlen($contents) !== $size || ! hash_equals($checksum, hash('sha256', $contents))) {
            throw new RuntimeException('Isi berkas di Google Drive telah berubah. Unduhan dibatalkan.');
        }

        return $contents;
    }

    public function permanentlyDelete(string $id): void
    {
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive dahulu.');
        }
        $connection = $this->connection();
        $this->verifyPrivate($connection['folder_id'], $connection['account_id'], folder: true);
        $metadata = $this->verifyPrivate($id, $connection['account_id'], allowTrashed: true);
        if (! in_array($metadata['mimeType'] ?? null, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('Hapus permanen hanya diizinkan untuk berkas dokumen, bukan folder.');
        }
        $response = $this->request('DELETE', 'files/'.$this->safeId($id));
        if (! in_array($response->status(), [200, 204], true)) {
            throw new RuntimeException('Penghapusan berkas Google Drive belum dapat dikonfirmasi.');
        }
    }

    /** @return array<string, mixed> */
    private function verifyPrivate(string $id, string $accountId, ?string $token = null, bool $folder = false, bool $allowTrashed = false): array
    {
        $meta = $this->request('GET', 'files/'.$this->safeId($id), [
            'fields' => 'id,shared,trashed,mimeType,owners(permissionId)',
        ], token: $token)->json();
        if (($meta['id'] ?? null) !== $id || ($meta['shared'] ?? false) || (! $allowTrashed && ($meta['trashed'] ?? false))
            || ($meta['owners'][0]['permissionId'] ?? null) !== $accountId
            || ($folder && ($meta['mimeType'] ?? null) !== 'application/vnd.google-apps.folder')) {
            throw new RuntimeException('Berkas dan folder arsip harus privat, tetap dimiliki akun terhubung, dan tidak berada di sampah Google Drive.');
        }

        return $meta;
    }

    private function safeId(string $id): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,255}$/', $id)) {
            throw new RuntimeException('Identitas berkas tidak valid.');
        }

        return $id;
    }

    /** @param array<string, mixed> $data */
    private function request(string $method, string $path, array $data = [], ?string $body = null, ?string $contentType = null, ?string $token = null, bool $stream = false): Response
    {
        try {
            $client = Http::withToken($token ?? $this->accessToken())->acceptJson()->connectTimeout(5)->timeout(35)
                ->withOptions(['allow_redirects' => false, 'stream' => $stream]);
            $url = $path === 'upload' ? 'https://www.googleapis.com/upload/drive/v3/files' : self::API.$path;
            if ($body !== null) {
                $response = $client->withBody($body, $contentType)->send($method, $url, ['query' => $data]);
            } elseif ($method === 'GET') {
                $response = $client->get($url, $data);
            } elseif ($method === 'PATCH') {
                $response = $client->patch($url, $data);
            } elseif ($method === 'DELETE') {
                $response = $client->delete($url);
            } else {
                $response = $client->post($url, $data);
            }
        } catch (ConnectionException) {
            throw new GoogleDriveConnectionException('network');
        }
        if (! $response->successful()) {
            $response->toPsrResponse()->getBody()->close();
            throw new GoogleDriveConnectionException(match (true) {
                $response->status() === 401 => 'reauthorize',
                $response->status() === 429 || $response->serverError() => 'unavailable',
                default => 'access',
            });
        }

        return $response;
    }

    private function accessToken(): string
    {
        if (! $this->connected()) {
            throw new RuntimeException('Hubungkan akun Google Drive sebelum menggunakan arsip.');
        }

        return Cache::lock('documents-google-connection', 120)->block(5, function (): string {
            $connection = $this->connection();
            if (($connection['expires_at'] ?? 0) <= now()->timestamp + 60) {
                $tokens = $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $connection['refresh_token']]);
                $connection['access_token'] = $tokens['access_token'];
                $connection['expires_at'] = now()->timestamp + (int) ($tokens['expires_in'] ?? 3600);
                $this->save($connection);
            }

            return $connection['access_token'];
        });
    }

    /** @param array<string, string> $data
     * @return array<string, mixed>
     */
    private function token(array $data): array
    {
        try {
            $response = Http::asForm()->connectTimeout(5)->timeout(20)->withOptions(['allow_redirects' => false])
                ->post('https://oauth2.googleapis.com/token', [
                    ...$data,
                    'client_id' => $this->settings->values()['client_id'],
                    'client_secret' => $this->settings->values()['client_secret'],
                ]);
        } catch (ConnectionException) {
            throw new GoogleDriveConnectionException('network');
        }
        // Jangan meneruskan respons atau exception Google yang dapat berisi token ke log.
        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw new GoogleDriveConnectionException(match (true) {
                $response->json('error') === 'invalid_client' => 'credentials',
                $response->status() === 429 || $response->serverError() => 'unavailable',
                default => 'reauthorize',
            });
        }

        return $response->json();
    }

    /** @return array<string, mixed> */
    private function connection(): array
    {
        $disk = Storage::disk('document_credentials');
        if (! $disk->exists(self::CONNECTION)) {
            return [];
        }
        try {
            $data = json_decode(Crypt::decryptString($disk->get(self::CONNECTION)), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new RuntimeException('Koneksi Google tidak dapat dibaca. Hubungi administrator server.');
        }

        return is_array($data) ? $data : [];
    }

    /** @param array<string, mixed> $data */
    private function save(array $data): void
    {
        $disk = Storage::disk('document_credentials');
        $temporary = Str::uuid().'.tmp';
        try {
            if (! $disk->put($temporary, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)))
                || ! $disk->move($temporary, self::CONNECTION)) {
                throw new RuntimeException('Koneksi Google gagal disimpan secara aman.');
            }
        } finally {
            $disk->delete($temporary);
        }
    }
}
