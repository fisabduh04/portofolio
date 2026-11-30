<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountEmailChangeNotice extends Notification
{
    public function __construct(public readonly string $newEmail, public readonly bool $confirmed = false) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->confirmed ? 'Email login akun sekolah telah berubah' : 'Permintaan perubahan email login akun sekolah')
            ->line($this->confirmed ? 'Pemilik alamat baru telah mengonfirmasi perubahan email login.' : 'Pengelola telah mengajukan perubahan email login. Email lama masih berlaku sampai alamat baru dikonfirmasi.')
            ->line('Alamat baru: '.$this->newEmail)
            ->line('Jika perubahan ini tidak Anda kenali, segera hubungi pengelola sekolah. Password tidak disertakan dalam pesan ini.');
    }
}
