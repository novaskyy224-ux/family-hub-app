<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FamilyInvitationAcceptanceControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createInvitation(
        string $email = 'member@example.com',
        ?string $expiresAt = null
    ): array {
        $family = Family::factory()->create();
        $inviter = User::factory()->create();

        $token = 'valid-invitation-token';

        $invitation = FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => $email,
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'expires_at' => $expiresAt ?? now()->addDays(7),
        ]);

        return [$family, $invitation, $token];
    }

    public function test_invited_user_can_view_invitation_page(): void
    {
        [$family, $invitation, $token] = $this->createInvitation();

        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $response = $this->actingAs($user)
            ->get(route('invitations.show', $token));

        $response->assertOk();
        $response->assertViewIs('invitations.show');
        $response->assertSee($family->name);
        $response->assertSee($invitation->email);
    }

    public function test_user_with_wrong_email_cannot_view_invitation(): void
    {
        [, , $token] = $this->createInvitation();

        $user = User::factory()->create([
            'email' => 'other@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('invitations.show', $token))
            ->assertForbidden();
    }

    public function test_invalid_invitation_token_returns_404(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('invitations.show', 'invalid-token'))
            ->assertNotFound();
    }

    public function test_expired_invitation_returns_404(): void
    {
        [, , $token] = $this->createInvitation(
            expiresAt: now()->subDay()
        );

        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('invitations.show', $token))
            ->assertNotFound();
    }

    public function test_invited_user_can_accept_invitation(): void
    {
        [$family, $invitation, $token] = $this->createInvitation();

        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $response = $this->actingAs($user)
            ->post(route('invitations.accept', $token));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas(
            'success',
            "Berhasil bergabung dengan {$family->name}."
        );

        $this->assertDatabaseHas('family_members', [
            'family_id' => $family->id,
            'user_id' => $user->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('family_invitations', [
            'id' => $invitation->id,
            'status' => 'accepted',
        ]);
    }

    public function test_guest_cannot_view_invitation_page(): void
    {
        [, , $token] = $this->createInvitation();

        $this->get(route('invitations.show', $token))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_accept_invitation(): void
    {
        [, , $token] = $this->createInvitation();

        $this->post(route('invitations.accept', $token))
            ->assertRedirect(route('login'));
    }
}
