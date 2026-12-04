<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyMemberControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_remove_member_through_http(): void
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

        $response = $this->actingAs($owner)->delete(route(
            'families.members.remove',
            ['family' => $family->id, 'member' => $target->id]
        ));

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'status' => 'removed',
        ]);
    }

    public function test_admin_can_remove_member_through_http(): void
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

        $response = $this->actingAs($admin)->delete(route(
            'families.members.remove',
            ['family' => $family->id, 'member' => $target->id]
        ));

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'status' => 'removed',
        ]);
    }

    public function test_regular_member_cannot_remove_another_member(): void
    {
        $family = Family::factory()->create();
        $member = User::factory()->create();
        $anotherMember = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $member->id,
        ]);

        $target = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $anotherMember->id,
        ]);

        $response = $this->actingAs($member)->delete(route(
            'families.members.remove',
            ['family' => $family->id, 'member' => $target->id]
        ));

        $response->assertForbidden();

        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'status' => 'active',
        ]);
    }

    public function test_owner_can_update_member_role_through_http(): void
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

        $response = $this->actingAs($owner)->patch(
            route('families.members.update-role', [
                'family' => $family->id,
                'member' => $target->id,
            ]),
            ['role' => 'admin']
        );

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_update_member_role_through_http(): void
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

        $response = $this->actingAs($admin)->patch(
            route('families.members.update-role', [
                'family' => $family->id,
                'member' => $target->id,
            ]),
            ['role' => 'admin']
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'role' => 'member',
        ]);
    }

    public function test_member_from_another_family_cannot_be_managed(): void
    {
        $familyA = Family::factory()->create();
        $familyB = Family::factory()->create();

        $owner = User::factory()->create();
        $otherMember = User::factory()->create();

        FamilyMember::factory()->owner()->create([
            'family_id' => $familyA->id,
            'user_id' => $owner->id,
        ]);

        $target = FamilyMember::factory()->create([
            'family_id' => $familyB->id,
            'user_id' => $otherMember->id,
        ]);

        $response = $this->actingAs($owner)->delete(route(
            'families.members.remove',
            ['family' => $familyA->id, 'member' => $target->id]
        ));

        $response->assertNotFound();

        $this->assertDatabaseHas('family_members', [
            'id' => $target->id,
            'status' => 'active',
        ]);
    }
}
