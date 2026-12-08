<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    /**
     * Build the verification mail (Indonesian).
     */
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject('Verifikasi Email Akun PayMe')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Satu langkah lagi: verifikasi alamat email Anda agar akun PayMe dapat dipakai sepenuhnya.')
            ->action('Verifikasi Email', $this->verificationUrl($notifiable))
            ->line("Tautan ini berlaku selama {$minutes} menit. Anda bisa meminta tautan baru dari halaman Akun.")
            ->line('Jika Anda tidak merasa mendaftar di PayMe, abaikan email ini.')
            ->salutation('Salam, Tim PayMe');
    }
}
