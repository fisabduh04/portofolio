<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConfirmAccountEmailChange extends Notification
{
    public function __construct(public readonly string $confirmationUrl) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Konfirmasi perubahan email akun sekolah')
            ->line('Pengelola mengajukan alamat ini sebagai email login baru akun sekolah Anda.')
            ->line('Email login lama tetap berlaku sampai Anda menyetujui perubahan. Tautan ini berlaku selama 30 menit.')
            ->action('Periksa dan konfirmasi email baru', $this->confirmationUrl)
            ->line('Anda tidak perlu memasukkan password melalui halaman konfirmasi. Jika tidak mengenali permintaan ini, abaikan pesan dan hubungi pengelola sekolah.');
    }
}
