<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_consistent_demo_data(): void
    {
        // Run seeder twice to verify idempotency.
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        // Verify total records.
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('families', 1);
        $this->assertDatabaseCount('family_members', 4);
        $this->assertDatabaseCount('finance_categories', 2);
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('bills', 2);
        $this->assertDatabaseCount('bill_payments', 1);

        // Verify family owner.
        $owner = User::where(
            'email',
            'owner@familyhub.test'
        )->firstOrFail();

        $family = Family::where(
            'name',
            'Keluarga Demo'
        )->firstOrFail();

        $this->assertEquals($owner->id, $family->created_by);

        // Verify family membership.
        $this->assertDatabaseHas('family_members', [
            'family_id' => $family->id,
            'user_id' => $owner->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        // Verify finance categories belong to the family.
        $this->assertDatabaseHas('finance_categories', [
            'family_id' => $family->id,
            'name' => 'Pemasukan',
            'type' => 'income',
        ]);

        $this->assertDatabaseHas('finance_categories', [
            'family_id' => $family->id,
            'name' => 'Pengeluaran',
            'type' => 'expense',
        ]);

        // Verify transactions belong to the family.
        $this->assertDatabaseHas('transactions', [
            'family_id' => $family->id,
            'description' => 'Gaji bulanan',
            'type' => 'income',
        ]);

        $this->assertDatabaseHas('transactions', [
            'family_id' => $family->id,
            'description' => 'Belanja kebutuhan rumah',
            'type' => 'expense',
        ]);

        // Verify bill and partial payment.
        $this->assertDatabaseHas('bills', [
            'family_id' => $family->id,
            'title' => 'Tagihan Listrik',
            'status' => 'unpaid',
        ]);

        $this->assertDatabaseHas('bill_payments', [
            'amount' => 200000,
            'notes' => 'Pembayaran sebagian tagihan listrik.',
        ]);
    }
}
