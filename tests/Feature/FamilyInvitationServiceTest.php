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

class FamilyInvitationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_owner_can_create_family_invitation(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $result = app(FamilyInvitationService::class)->invite(
            $family,
            $owner,
            'NEWUSER@example.com'
        );

        $invitation = $result['invitation'];

        $this->assertDatabaseHas('family_invitations', [
            'id' => $invitation->id,
            'family_id' => $family->id,
            'invited_by' => $owner->id,
            'email' => 'newuser@example.com',
            'status' => 'pending',
        ]);

        $this->assertTrue(
            Hash::check($result['token'], $invitation->token_hash)
        );

        $this->assertNotSame(
            $result['token'],
            $invitation->token_hash
        );

        $this->assertEqualsWithDelta(
            now()->addDays(7)->timestamp,
            $invitation->expires_at->timestamp,
            1
        );
    }

    public function test_new_invitation_revokes_previous_pending_invitation(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $previousInvitation = FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'email' => 'member@example.com',
            'status' => 'pending',
        ]);

        $result = app(FamilyInvitationService::class)->invite(
            $family,
            $owner,
            'member@example.com'
        );

        $this->assertDatabaseHas('family_invitations', [
            'id' => $previousInvitation->id,
            'status' => 'revoked',
        ]);

        $this->assertDatabaseHas('family_invitations', [
            'id' => $result['invitation']->id,
            'status' => 'pending',
        ]);
    }

    public function test_existing_family_member_cannot_be_invited_again(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);

        app(FamilyInvitationService::class)->invite(
            $family,
            $owner,
            'member@example.com'
        );
    }

    public function test_removed_family_member_can_be_invited_again(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $membership = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => 'removed',
        ]);

        $result = app(FamilyInvitationService::class)->invite(
            $family,
            $owner,
            'member@example.com'
        );

        $this->assertDatabaseHas('family_invitations', [
            'id' => $result['invitation']->id,
            'family_id' => $family->id,
            'email' => 'member@example.com',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('family_members', [
            'id' => $membership->id,
            'status' => 'removed',
        ]);
    }

    public function test_removed_member_can_accept_invitation_and_reactivate_existing_membership(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create([
            'email' => 'member@example.com',
        ]);

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $membership = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'admin',
            'status' => 'removed',
        ]);

        $plainToken = str_repeat('a', 64);

        $invitation = FamilyInvitation::factory()->create([
            'family_id' => $family->id,
            'invited_by' => $owner->id,
            'email' => 'member@example.com',
            'token_hash' => Hash::make($plainToken),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        app(FamilyInvitationService::class)->accept(
            $plainToken,
            $member
        );

        $this->assertDatabaseHas('family_members', [
            'id' => $membership->id,
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        $this->assertDatabaseCount('family_members', 2);

        $this->assertDatabaseHas('family_invitations', [
            'id' => $invitation->id,
            'status' => 'accepted',
        ]);
    }

    public function test_regular_member_cannot_create_family_invitation(): void
    {
        $family = Family::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        $this->expectException(AuthorizationException::class);

        app(FamilyInvitationService::class)->invite(
            $family,
            $member,
            'newuser@example.com'
        );
    }
}
