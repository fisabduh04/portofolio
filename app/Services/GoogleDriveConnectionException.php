<?php

namespace App\Services;

use RuntimeException;

class GoogleDriveConnectionException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct(match ($reason) {
            'reauthorize' => 'Izin Google sudah tidak berlaku. Hubungkan ulang akun sekolah yang sama.',
            'credentials' => 'Kredensial OAuth ditolak Google. Periksa Client ID dan Client Secret.',
            'network' => 'Server aplikasi tidak dapat menghubungi Google. Coba kembali setelah koneksi tersedia.',
            'unavailable' => 'Layanan Google sedang membatasi atau belum dapat melayani permintaan. Coba beberapa saat lagi.',
            'account' => 'Akun Google berbeda dari pemilik arsip. Gunakan akun sekolah yang sudah terhubung.',
            'configuration' => 'Pengaturan belum lengkap atau akun belum dihubungkan.',
            default => 'Akses arsip belum dapat diverifikasi. Periksa izin akun dan akses privat folder di Google Drive.',
        });
    }
}
