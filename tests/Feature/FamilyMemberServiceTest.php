<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\FamilyMemberService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FamilyMemberServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_remove_active_member(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $target = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $removed = app(FamilyMemberService::class)->removeMember(
            $family,
            $owner,
            $target
        );

        $this->assertSame('removed', $removed->status);
        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'status' => 'removed',
        ]);
    }

    public function test_admin_can_remove_member_but_not_another_admin(): void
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

        $service = app(FamilyMemberService::class);

        $removed = $service->removeMember(
            $family,
            $admin,
            $memberMembership
        );

        $this->assertSame('removed', $removed->status);

        try {
            $service->removeMember($family, $admin, $adminMembership);
            $this->fail('Admin seharusnya tidak dapat mengeluarkan Admin lain.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('family_members', [
                'id' => $adminMembership->id,
                'status' => 'active',
            ]);
        }
    }

    public function test_owner_can_change_member_role(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $target = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'role' => 'member',
        ]);

        $updated = app(FamilyMemberService::class)->changeRole(
            $family,
            $owner,
            $target,
            'admin'
        );

        $this->assertSame('admin', $updated->role);
    }

    public function test_admin_cannot_change_member_role(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->admin()->create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
        ]);

        $target = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $this->expectException(AuthorizationException::class);

        app(FamilyMemberService::class)->changeRole(
            $family,
            $admin,
            $target,
            'admin'
        );
    }

    public function test_owner_role_cannot_be_assigned_through_role_management(): void
    {
        $family = Family::factory()->create();
        $owner = User::factory()->create();
        $member = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $owner->id,
        ]);

        $target = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $this->expectException(ValidationException::class);

        app(FamilyMemberService::class)->changeRole(
            $family,
            $owner,
            $target,
            'owner'
        );
    }

    public function test_member_cannot_remove_themself(): void
    {
        $family = Family::factory()->create();
        $member = User::factory()->create();

        $membership = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $this->expectException(AuthorizationException::class);

        app(FamilyMemberService::class)->removeMember(
            $family,
            $member,
            $membership
        );
    }
}
