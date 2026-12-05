<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_member_can_access_finance_page(): void
    {
        $context = $this->createFinanceContext();

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('Keuangan '.$context['family']->name);
        $response->assertSee('Tambah Transaksi');
        $response->assertSee('Riwayat Transaksi');
    }

    public function test_member_only_sees_own_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction(
            $context,
            $context['member'],
            'TRANSAKSI_MILIK_MEMBER'
        );

        $this->createTransaction(
            $context,
            $context['otherMember'],
            'TRANSAKSI_MILIK_ANGGOTA_LAIN'
        );

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertDontSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_owner_can_see_all_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction(
            $context,
            $context['member'],
            'TRANSAKSI_MILIK_MEMBER'
        );

        $this->createTransaction(
            $context,
            $context['otherMember'],
            'TRANSAKSI_MILIK_ANGGOTA_LAIN'
        );

        $response = $this->actingAs($context['owner'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_admin_can_see_all_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction(
            $context,
            $context['member'],
            'TRANSAKSI_MILIK_MEMBER'
        );

        $this->createTransaction(
            $context,
            $context['otherMember'],
            'TRANSAKSI_MILIK_ANGGOTA_LAIN'
        );

        $response = $this->actingAs($context['admin'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_all_active_members_can_see_all_transactions_with_all_members_visibility(): void
    {
        $context = $this->createFinanceContext('all_members');

        $this->createTransaction(
            $context,
            $context['member'],
            'TRANSAKSI_MILIK_MEMBER'
        );

        $this->createTransaction(
            $context,
            $context['otherMember'],
            'TRANSAKSI_MILIK_ANGGOTA_LAIN'
        );

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_non_member_cannot_access_finance_page(): void
    {
        $context = $this->createFinanceContext();
        $outsider = User::factory()->create();

        $response = $this->actingAs($outsider)
            ->get(route('families.finance.index', $context['family']));

        $response->assertForbidden();
    }

    public function test_pending_member_cannot_access_finance_page(): void
    {
        $context = $this->createFinanceContext();
        $pendingMember = User::factory()->create();

        FamilyMember::factory()->pending()->create([
            'family_id' => $context['family']->id,
            'user_id' => $pendingMember->id,
        ]);

        $response = $this->actingAs($pendingMember)
            ->get(route('families.finance.index', $context['family']));

        $response->assertForbidden();
    }

    private function createFinanceContext(
        string $visibility = 'admin_only'
    ): array {
        $family = Family::factory()->create([
            'finance_visibility' => $visibility,
        ]);

        $owner = $this->addMember($family, 'owner');
        $admin = $this->addMember($family, 'admin');
        $member = $this->addMember($family, 'member');
        $otherMember = $this->addMember($family, 'member');

        $category = FinanceCategory::factory()->expense()->create([
            'family_id' => $family->id,
        ]);

        return compact(
            'family',
            'owner',
            'admin',
            'member',
            'otherMember',
            'category'
        );
    }

    private function addMember(Family $family, string $role): User
    {
        $user = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    private function createTransaction(
        array $context,
        User $creator,
        string $description
    ): Transaction {
        return Transaction::factory()->create([
            'family_id' => $context['family']->id,
            'category_id' => $context['category']->id,
            'created_by' => $creator->id,
            'type' => 'expense',
            'description' => $description,
        ]);
    }
}
