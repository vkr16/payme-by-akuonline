<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangedNotification extends Notification
{
    public function __construct(
        public string $name,
        public string $newEmail,
        public ?string $ip = null,
        public ?string $changedAt = null,
    ) {
        $this->changedAt ??= now()->timezone(config('app.timezone'))->format('d M Y H:i');
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Email Akun PayMe Anda Telah Diubah')
            ->greeting('Halo, '.$this->name.'!')
            ->line('Alamat email akun PayMe Anda diubah menjadi '.$this->newEmail.' pada '.$this->changedAt.'.')
            ->line('Mulai sekarang, gunakan email baru tersebut untuk masuk.');

        if ($this->ip) {
            $message->line('Alamat IP: '.$this->ip);
        }

        return $message
            ->line('Jika ini bukan Anda, segera hubungi kami agar akun Anda dapat diamankan.')
            ->salutation('Salam, Tim PayMe');
    }
}
