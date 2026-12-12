<?php

namespace App\Services;

use InvalidArgumentException;
use LogicException;

class BarcodeSecurityService
{
    public function generatePayload(string $nis): string
    {
        if (! preg_match('/\A[A-Za-z0-9._\/-]{1,50}\z/D', $nis)) {
            throw new InvalidArgumentException('NIPD kartu harus berisi huruf, angka, titik, garis miring, atau tanda hubung.');
        }

        return $nis.'|'.substr(hash_hmac('sha256', 'student-card:v1:'.$nis, $this->key()), 0, 32);
    }

    public function verifyPayload(string $rawBarcode): ?string
    {
        if (! preg_match('/\A([A-Za-z0-9._\/-]{1,50})\|[a-f0-9]{32}\z/D', $rawBarcode, $matches)) {
            return null;
        }

        return hash_equals($this->generatePayload($matches[1]), $rawBarcode) ? $matches[1] : null;
    }

    private function key(): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }
        if (! is_string($key) || strlen($key) < 16) {
            throw new LogicException('APP_KEY belum siap untuk tanda tangan kartu.');
        }

        return $key;
    }
}
