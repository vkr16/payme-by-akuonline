<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function __construct(#[\SensitiveParameter] $token)
    {
        parent::__construct($token);
    }

    /**
     * Build the reset password mail (Indonesian).
     */
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi PayMe')
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun PayMe Anda.')
            ->action('Atur Ulang Kata Sandi', $this->resetUrl($notifiable))
            ->line("Tautan ini hanya berlaku selama {$minutes} menit dan hanya bisa dipakai satu kali.")
            ->line('Jika Anda tidak merasa memintanya, abaikan email ini. Kata sandi Anda tidak akan berubah.')
            ->salutation('Salam, Tim PayMe');
    }
}
