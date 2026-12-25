<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $token
    ) {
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
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Reset Kata Sandi — Aplika Portal Sekolah')
            ->greeting('Halo, '.($notifiable->name ?? 'Pengguna').'!')
            ->line('Kami menerima permintaan untuk mereset kata sandi akun Aplika Portal Sekolah Anda.')
            ->action('Buat Kata Sandi Baru', $url)
            ->line("Tautan ini berlaku selama {$expire} menit.")
            ->line('Jika Anda tidak meminta reset kata sandi, abaikan email ini — akun Anda tetap aman.')
            ->salutation('Salam hangat, Tim Aplika Portal Sekolah');
    }
}
