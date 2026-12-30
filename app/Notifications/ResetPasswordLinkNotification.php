<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Time-limited email password reset link notification for KasKelas (no OTP).
 */
class ResetPasswordLinkNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Reset Password Akun KasKelas')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna KasKelas') . '!')
            ->line('Kami menerima permintaan untuk mengatur ulang password akun KasKelas Anda.')
            ->action('Atur Ulang Password', $url)
            ->line("Tautan reset password ini berlaku selama {$expireMinutes} menit.")
            ->line('Jika Anda tidak merasa meminta reset password, abaikan email ini.');
    }
}
