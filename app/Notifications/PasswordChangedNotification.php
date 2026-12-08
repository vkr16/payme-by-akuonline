<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public ?string $ip = null,
        public ?string $changedAt = null,
    ) {
        $this->changedAt ??= now()->timezone(config('app.timezone'))->format('d M Y H:i');
        $this->afterCommit();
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
            ->subject('Kata Sandi PayMe Anda Telah Diubah')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kata sandi akun PayMe Anda baru saja diubah pada '.$this->changedAt.'.');

        if ($this->ip) {
            $message->line('Alamat IP: '.$this->ip);
        }

        return $message
            ->line('Jika ini bukan Anda, segera atur ulang kata sandi Anda.')
            ->action('Atur Ulang Kata Sandi', route('password.request'))
            ->salutation('Salam, Tim PayMe');
    }
}
