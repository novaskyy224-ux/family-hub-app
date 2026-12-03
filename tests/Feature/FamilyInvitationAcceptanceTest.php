<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyInvitation;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\FamilyInvitationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FamilyInvitationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_accept_valid_invitation(): void
    {
        $family = Family::factory()->create();
        $inviter = User::factory()->create();
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $inviter->id,
        ]);

        $token = 'valid-invitation-token';

        $invitation = FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => 'member@example.com',
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        $result = app(FamilyInvitationService::class)->accept(
            $token,
            $user
        );

        $this->assertSame('accepted', $result->status);
        $this->assertNotNull($result->accepted_at);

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

    public function test_user_cannot_accept_invitation_with_wrong_email(): void
    {
        $family = Family::factory()->create();
        $inviter = User::factory()->create();
        $user = User::factory()->create([
            'email' => 'other@example.com',
        ]);

        $token = 'valid-invitation-token';

        $invitation = FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => 'member@example.com',
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        try {
            app(FamilyInvitationService::class)->accept($token, $user);
            $this->fail('Expected authorization exception.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('family_invitations', [
                'id' => $invitation->id,
                'status' => 'pending',
            ]);

            $this->assertDatabaseCount('family_members', 0);
        }
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $family = Family::factory()->create();
        $inviter = User::factory()->create();
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $token = 'expired-invitation-token';

        FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => 'member@example.com',
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'expires_at' => now()->subDay(),
        ]);

        $this->expectException(ValidationException::class);

        app(FamilyInvitationService::class)->accept($token, $user);
    }

    public function test_invitation_cannot_be_accepted_twice(): void
    {
        $family = Family::factory()->create();
        $inviter = User::factory()->create();
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        $token = 'one-time-invitation-token';

        FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => 'member@example.com',
            'token_hash' => Hash::make($token),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        $service = app(FamilyInvitationService::class);

        $service->accept($token, $user);

        $this->expectException(ValidationException::class);

        $service->accept($token, $user);
    }

    public function test_invalid_token_cannot_be_accepted(): void
    {
        $family = Family::factory()->create();
        $inviter = User::factory()->create();
        $user = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $inviter->id,
            'email' => 'member@example.com',
            'token_hash' => Hash::make('another-token'),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        $this->expectException(ValidationException::class);

        app(FamilyInvitationService::class)->accept(
            'invalid-token',
            $user
        );
    }
}
