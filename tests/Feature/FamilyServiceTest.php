<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\FamilyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_family_and_assigns_creator_as_owner(): void
    {
        $creator = User::factory()->create();

        $family = app(FamilyService::class)->create($creator, [
            'name' => 'Keluarga Harmonis',
            'description' => 'Workspace keluarga kami.',
        ]);

        $this->assertInstanceOf(Family::class, $family);

        $this->assertDatabaseHas('families', [
            'id' => $family->id,
            'name' => 'Keluarga Harmonis',
            'created_by' => $creator->id,
            'finance_visibility' => 'admin_only',
        ]);

        $this->assertDatabaseHas('family_members', [
            'family_id' => $family->id,
            'user_id' => $creator->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->assertNotNull(
            FamilyMember::where('family_id', $family->id)
                ->where('user_id', $creator->id)
                ->first()
                ->joined_at
        );
    }

    public function test_it_uses_authenticated_creator_instead_of_supplied_creator_id(): void
    {
        $creator = User::factory()->create();
        $anotherUser = User::factory()->create();

        $family = app(FamilyService::class)->create($creator, [
            'name' => 'Keluarga Test',
            'created_by' => $anotherUser->id,
        ]);

        $this->assertDatabaseHas('families', [
            'id' => $family->id,
            'created_by' => $creator->id,
        ]);

        $this->assertDatabaseHas('family_members', [
            'family_id' => $family->id,
            'user_id' => $creator->id,
            'role' => 'owner',
        ]);

        $this->assertDatabaseMissing('family_members', [
            'family_id' => $family->id,
            'user_id' => $anotherUser->id,
        ]);
    }
}
