<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class FamilyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_authenticated_user_can_create_family(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(
            Gate::forUser($user)->allows('create', Family::class)
        );
    }

    public function test_active_member_can_view_family(): void
    {
        $family = Family::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'status' => 'active',
        ]);

        $this->assertTrue(
            Gate::forUser($member)->allows('view', $family)
        );
    }

    public function test_non_member_cannot_view_family(): void
    {
        $family = Family::factory()->create();
        $user = User::factory()->create();

        $this->assertFalse(
            Gate::forUser($user)->allows('view', $family)
        );
    }

    public function test_only_active_owner_or_admin_can_update_family(): void
    {
        $family = Family::factory()->create();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
        ]);

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('update', $family));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $family));
        $this->assertFalse(Gate::forUser($member)->allows('update', $family));
    }

    public function test_only_active_owner_can_delete_family(): void
    {
        $family = Family::factory()->create();

        $owner = User::factory()->create();
        $admin = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
        ]);

        $this->assertTrue(Gate::forUser($owner)->allows('delete', $family));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $family));
    }

    public function test_pending_member_cannot_view_or_update_family(): void
    {
        $family = Family::factory()->create();
        $user = User::factory()->create();

        FamilyMember::factory()->pending()->create([
            'family_id' => $family->id,
            'user_id' => $user->id,
        ]);

        $this->assertFalse(Gate::forUser($user)->allows('view', $family));
        $this->assertFalse(Gate::forUser($user)->allows('update', $family));
    }

    public function test_only_active_owner_or_admin_can_invite_members(): void
    {
        $family = Family::factory()->create();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $pendingAdmin = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
        ]);

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        FamilyMember::factory()->admin()->pending()->create([
            'family_id' => $family->id,
            'user_id' => $pendingAdmin->id,
        ]);

        $this->assertTrue(
            Gate::forUser($owner)->allows('invite', $family)
        );

        $this->assertTrue(
            Gate::forUser($admin)->allows('invite', $family)
        );

        $this->assertFalse(
            Gate::forUser($member)->allows('invite', $family)
        );

        $this->assertFalse(
            Gate::forUser($pendingAdmin)->allows('invite', $family)
        );
    }
}
