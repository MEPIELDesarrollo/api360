<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $url = "{$frontendUrl}/set-password?token={$this->token}&email=" . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Invitación a MEPIEL 360 - Configura tu contraseña')
            ->greeting("Hola, {$notifiable->name}")
            ->line('Se ha creado una cuenta para ti en MEPIEL 360.')
            ->line('Haz clic en el siguiente botón para definir tu contraseña (mínimo 8 caracteres) y activar tu acceso:')
            ->action('Definir mi contraseña', $url)
            ->line('Si no esperabas este correo, puedes ignorarlo.')
            ->salutation('Saludos, Equipo MEPIEL 360');
    }
}