<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FamilyWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_family_workspace(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('families.store'), [
            'name' => 'Eko Family',
            'description' => 'Keluarga harmonis yang saling menyayangi.',
        ]);

        $response->assertRedirect(route('dashboard'));

        $response->assertSessionHas(
            'success',
            'Workspace keluarga berhasil dibuat.'
        );

        $this->assertDatabaseHas('families', [
            'name' => 'Eko Family',
            'description' => 'Keluarga harmonis yang saling menyayangi.',
            'created_by' => $user->id,
        ]);
    }

    public function test_workspace_creator_is_registered_as_active_owner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('families.store'), [
            'name' => 'Eko Family',
            'description' => 'Keluarga harmonis.',
        ]);

        $family = Family::where('name', 'Eko Family')->firstOrFail();

        $this->assertDatabaseHas('family_members', [
            'family_id' => $family->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->assertNotNull(
            FamilyMember::where('family_id', $family->id)
                ->where('user_id', $user->id)
                ->first()
                ->joined_at
        );
    }

    public function test_new_family_workspace_has_default_income_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('families.store'), [
            'name' => 'Eko Family',
            'description' => 'Keluarga harmonis.',
        ]);

        $family = Family::where('name', 'Eko Family')->firstOrFail();

        $this->assertDatabaseHas('finance_categories', [
            'family_id' => $family->id,
            'name' => 'Pemasukan',
            'type' => 'income',
        ]);
    }

    public function test_new_family_workspace_has_default_expense_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('families.store'), [
            'name' => 'Eko Family',
            'description' => 'Keluarga harmonis.',
        ]);

        $family = Family::where('name', 'Eko Family')->firstOrFail();

        $this->assertDatabaseHas('finance_categories', [
            'family_id' => $family->id,
            'name' => 'Pengeluaran',
            'type' => 'expense',
        ]);
    }

    public function test_dashboard_displays_active_family_workspace(): void
    {
        $user = User::factory()->create();

        $family = Family::factory()->create([
            'name' => 'Eko Family',
            'description' => 'Keluarga harmonis dengan lima anggota.',
        ]);

        FamilyMember::factory()->owner()->create([
            'family_id' => $family->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Eko Family');
        $response->assertSee('Keluarga harmonis dengan lima anggota.');
        $response->assertSee('Owner');
        $response->assertSee('1 anggota aktif');
    }

    public function test_guest_cannot_access_family_workspace_creation_page(): void
    {
        $response = $this->get(route('families.create'));

        $response->assertRedirect(route('login'));
    }
}
