<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Notifications\FamilyInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FamilyInvitationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_invite_member_and_trigger_notification(): void
    {
        Notification::fake();

        $family = Family::factory()->create();
        $owner = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->from('/dashboard')
            ->post(route('families.invitations.store', $family), [
                'email' => 'newmember@example.com',
            ]);

        $response->assertRedirect('/dashboard');

        $this->assertDatabaseHas('family_invitations', [
            'family_id' => $family->id,
            'invited_by' => $owner->id,
            'email' => 'newmember@example.com',
            'status' => 'pending',
        ]);

        Notification::assertSentOnDemand(
            FamilyInvitationNotification::class,
            function ($notification, $channels, $notifiable): bool {
                return in_array('mail', $channels)
                    && $notifiable->routeNotificationFor('mail')
                        === 'newmember@example.com';
            }
        );
    }

    public function test_admin_can_invite_member(): void
    {
        Notification::fake();

        $family = Family::factory()->create();
        $admin = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)
            ->from('/dashboard')
            ->post(route('families.invitations.store', $family), [
                'email' => 'member@example.com',
            ]);

        $response->assertRedirect('/dashboard');

        $this->assertDatabaseHas('family_invitations', [
            'family_id' => $family->id,
            'email' => 'member@example.com',
            'status' => 'pending',
        ]);

        Notification::assertSentOnDemand(
            FamilyInvitationNotification::class
        );
    }

    public function test_regular_member_cannot_invite_member(): void
    {
        Notification::fake();

        $family = Family::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        $response = $this->actingAs($member)
            ->post(route('families.invitations.store', $family), [
                'email' => 'newmember@example.com',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('family_invitations', 0);

        Notification::assertNothingSent();
    }

    public function test_invalid_email_is_rejected(): void
    {
        Notification::fake();

        $family = Family::factory()->create();
        $owner = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->from('/dashboard')
            ->post(route('families.invitations.store', $family), [
                'email' => 'not-an-email',
            ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHasErrors('email');

        $this->assertDatabaseCount('family_invitations', 0);

        Notification::assertNothingSent();
    }

    public function test_guest_cannot_send_family_invitation(): void
    {
        $family = Family::factory()->create();

        $response = $this->post(
            route('families.invitations.store', $family),
            ['email' => 'member@example.com']
        );

        $response->assertRedirect(route('login'));

        $this->assertDatabaseCount('family_invitations', 0);
    }
}
