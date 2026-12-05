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

    public function test_owner_can_manage_active_admin_and_member(): void
    {
        $family = Family::factory()->create();

        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $adminMembership = FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
        ]);

        $memberMembership = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $this->assertTrue(
            Gate::forUser($owner)->allows('removeMember', [$family, $adminMembership])
        );

        $this->assertTrue(
            Gate::forUser($owner)->allows('removeMember', [$family, $memberMembership])
        );

        $this->assertTrue(
            Gate::forUser($owner)->allows('changeMemberRole', [$family, $adminMembership])
        );

        $this->assertTrue(
            Gate::forUser($owner)->allows('changeMemberRole', [$family, $memberMembership])
        );
    }

    public function test_admin_can_manage_only_active_members(): void
    {
        $family = Family::factory()->create();

        $admin = User::factory()->create();
        $member = User::factory()->create();
        $anotherAdmin = User::factory()->create();

        FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
        ]);

        $memberMembership = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $adminMembership = FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $anotherAdmin->id,
        ]);

        $this->assertTrue(
            Gate::forUser($admin)->allows('removeMember', [$family, $memberMembership])
        );

        $this->assertFalse(
            Gate::forUser($admin)->allows('removeMember', [$family, $adminMembership])
        );

        $this->assertFalse(
            Gate::forUser($admin)->allows('changeMemberRole', [$family, $memberMembership])
        );
    }

    public function test_member_cannot_manage_other_members(): void
    {
        $family = Family::factory()->create();

        $member = User::factory()->create();
        $anotherMember = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $targetMembership = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $anotherMember->id,
        ]);

        $this->assertFalse(
            Gate::forUser($member)->allows('removeMember', [$family, $targetMembership])
        );

        $this->assertFalse(
            Gate::forUser($member)->allows('changeMemberRole', [$family, $targetMembership])
        );
    }
}
