<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyInvitation;
use App\Models\User;
use App\Notifications\FamilyInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FamilyInvitationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_family_invitation_notification_contains_correct_details(): void
    {
        Notification::fake();

        $family = Family::factory()->create([
            'name' => 'Eko Family',
        ]);

        $inviter = User::factory()->create([
            'name' => 'Dianda',
        ]);

        $invitation = FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => 'member@example.com',
            'expires_at' => now()->addDays(7),
        ]);

        $token = 'test-invitation-token';

        Notification::route('mail', $invitation->email)
            ->notify(
                new FamilyInvitationNotification($invitation, $token)
            );

        Notification::assertSentOnDemand(
            FamilyInvitationNotification::class,
            function ($notification, $channels, $notifiable) use (
                $family,
                $inviter,
                $invitation,
                $token
            ): bool {
                $this->assertInstanceOf(
                    AnonymousNotifiable::class,
                    $notifiable
                );

                $this->assertSame(
                    $invitation->email,
                    $notifiable->routeNotificationFor('mail')
                );

                $this->assertContains('mail', $channels);

                $mail = $notification->toMail($notifiable);

                $this->assertSame(
                    "Undangan bergabung ke {$family->name} di FamilyHub",
                    $mail->subject
                );

                $this->assertSame(
                    url('/invitations/'.$token),
                    $mail->actionUrl
                );

                $this->assertSame('Lihat Undangan', $mail->actionText);

                $this->assertStringContainsString(
                    $inviter->name,
                    implode(' ', $mail->introLines)
                );

                $this->assertStringContainsString(
                    $family->name,
                    implode(' ', $mail->introLines)
                );

                config(['app.name' => 'FamilyHub']);
                $renderedMail = (string) $mail->render();

                $this->assertStringContainsString('FamilyHub', $renderedMail);
                $this->assertStringNotContainsString('Laravel Logo', $renderedMail);

                return true;
            }
        );
    }
}
