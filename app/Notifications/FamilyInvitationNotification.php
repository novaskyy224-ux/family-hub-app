<?php

namespace App\Notifications;

use App\Models\FamilyInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class FamilyInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public FamilyInvitation $invitation,
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $familyName = $this->invitation->family->name;
        $inviterName = $this->invitation->inviter->name;
        $acceptanceUrl = URL::to('/invitations/'.$this->token);

        return (new MailMessage)
            ->subject("Undangan bergabung ke {$familyName} di FamilyHub")
            ->greeting('Halo!')
            ->line("{$inviterName} mengundang Anda bergabung ke keluarga {$familyName} di FamilyHub.")
            ->line('Dengan FamilyHub, Anda dapat berkolaborasi mengelola aktivitas dan kebutuhan keluarga.')
            ->action('Lihat Undangan', $acceptanceUrl)
            ->line('Undangan ini berlaku selama 7 hari sejak dibuat.')
            ->line('Jika Anda tidak mengenal pengundang, abaikan email ini.');
    }
}
