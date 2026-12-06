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
        $response->assertSee('Total Pemasukan');
        $response->assertSee('Total Pengeluaran');
        $response->assertSee('Saldo Bersih');
    }

    public function test_member_only_sees_own_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_MILIK_MEMBER');
        $this->createTransaction($context, $context['otherMember'], 'TRANSAKSI_MILIK_ANGGOTA_LAIN');

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertDontSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_owner_can_see_all_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_MILIK_MEMBER');
        $this->createTransaction($context, $context['otherMember'], 'TRANSAKSI_MILIK_ANGGOTA_LAIN');

        $response = $this->actingAs($context['owner'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_admin_can_see_all_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_MILIK_MEMBER');
        $this->createTransaction($context, $context['otherMember'], 'TRANSAKSI_MILIK_ANGGOTA_LAIN');

        $response = $this->actingAs($context['admin'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_all_active_members_can_see_all_transactions_with_all_members_visibility(): void
    {
        $context = $this->createFinanceContext('all_members');

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_MILIK_MEMBER');
        $this->createTransaction($context, $context['otherMember'], 'TRANSAKSI_MILIK_ANGGOTA_LAIN');

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_MEMBER');
        $response->assertSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
    }

    public function test_member_summary_only_counts_own_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'Pemasukan pribadi', 'income', 100000);
        $this->createTransaction($context, $context['member'], 'Pengeluaran pribadi', 'expense', 25000);
        $this->createTransaction($context, $context['otherMember'], 'Pemasukan anggota lain', 'income', 900000);
        $this->createTransaction($context, $context['otherMember'], 'Pengeluaran anggota lain', 'expense', 50000);

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('Rp100.000');
        $response->assertSee('Rp25.000');
        $response->assertSee('Rp75.000');
        $response->assertDontSee('Rp900.000');
    }

    public function test_owner_summary_counts_all_family_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'Pemasukan member', 'income', 100000);
        $this->createTransaction($context, $context['otherMember'], 'Pemasukan anggota lain', 'income', 900000);
        $this->createTransaction($context, $context['member'], 'Pengeluaran member', 'expense', 25000);
        $this->createTransaction($context, $context['otherMember'], 'Pengeluaran anggota lain', 'expense', 50000);

        $response = $this->actingAs($context['owner'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('Rp1.000.000');
        $response->assertSee('Rp75.000');
        $response->assertSee('Rp925.000');
    }

    public function test_member_summary_counts_all_family_transactions_with_all_members_visibility(): void
    {
        $context = $this->createFinanceContext('all_members');

        $this->createTransaction($context, $context['member'], 'Pemasukan member', 'income', 100000);
        $this->createTransaction($context, $context['otherMember'], 'Pemasukan anggota lain', 'income', 900000);
        $this->createTransaction($context, $context['member'], 'Pengeluaran member', 'expense', 25000);
        $this->createTransaction($context, $context['otherMember'], 'Pengeluaran anggota lain', 'expense', 50000);

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('Rp1.000.000');
        $response->assertSee('Rp75.000');
        $response->assertSee('Rp925.000');
    }

    public function test_finance_summary_displays_zero_when_no_transactions_exist(): void
    {
        $context = $this->createFinanceContext();

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', $context['family']));

        $response->assertOk();
        $response->assertSee('Rp0', false);
    }

    public function test_date_range_filter_limits_transaction_history_and_summary(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_SEBELUM', 'income', 100000, '2026-12-01');
        $this->createTransaction($context, $context['member'], 'PEMASUKAN_PERIODE', 'income', 200000, '2026-12-05');
        $this->createTransaction($context, $context['member'], 'PENGELUARAN_PERIODE', 'expense', 50000, '2026-12-08');
        $this->createTransaction($context, $context['member'], 'TRANSAKSI_SESUDAH', 'expense', 70000, '2026-12-12');

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', [
                'family' => $context['family'],
                'date_from' => '2026-12-05',
                'date_to' => '2026-12-10',
            ]));

        $response->assertOk();
        $response->assertSee('PEMASUKAN_PERIODE');
        $response->assertSee('PENGELUARAN_PERIODE');
        $response->assertDontSee('TRANSAKSI_SEBELUM');
        $response->assertDontSee('TRANSAKSI_SESUDAH');
        $response->assertSee('Rp200.000');
        $response->assertSee('Rp50.000');
        $response->assertSee('Rp150.000');
    }

    public function test_date_from_filter_limits_transactions_and_summary(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_LAMA', 'income', 100000, '2026-11-30');
        $this->createTransaction($context, $context['member'], 'TRANSAKSI_BARU', 'income', 200000, '2026-12-05');

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', [
                'family' => $context['family'],
                'date_from' => '2026-12-01',
            ]));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_BARU');
        $response->assertDontSee('TRANSAKSI_LAMA');
        $response->assertSee('Rp200.000');
    }

    public function test_date_to_filter_limits_transactions_and_summary(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_LAMA', 'income', 100000, '2026-12-05');
        $this->createTransaction($context, $context['member'], 'TRANSAKSI_BARU', 'income', 200000, '2026-12-15');

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', [
                'family' => $context['family'],
                'date_to' => '2026-12-10',
            ]));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_LAMA');
        $response->assertDontSee('TRANSAKSI_BARU');
        $response->assertSee('Rp100.000');
    }

    public function test_date_filter_preserves_admin_only_transaction_visibility(): void
    {
        $context = $this->createFinanceContext();

        $this->createTransaction($context, $context['member'], 'TRANSAKSI_MILIK_SENDIRI', 'income', 100000, '2026-12-05');
        $this->createTransaction($context, $context['otherMember'], 'TRANSAKSI_MILIK_ANGGOTA_LAIN', 'income', 900000, '2026-12-05');

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', [
                'family' => $context['family'],
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-10',
            ]));

        $response->assertOk();
        $response->assertSee('TRANSAKSI_MILIK_SENDIRI');
        $response->assertDontSee('TRANSAKSI_MILIK_ANGGOTA_LAIN');
        $response->assertSee('Rp100.000');
        $response->assertDontSee('Rp900.000');
    }

    public function test_date_to_before_date_from_is_rejected(): void
    {
        $context = $this->createFinanceContext();

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', [
                'family' => $context['family'],
                'date_from' => '2026-12-10',
                'date_to' => '2026-12-01',
            ]));

        $response->assertRedirect();
        $response->assertSessionHasErrors('date_to');
    }

    public function test_invalid_date_format_is_rejected(): void
    {
        $context = $this->createFinanceContext();

        $response = $this->actingAs($context['member'])
            ->get(route('families.finance.index', [
                'family' => $context['family'],
                'date_from' => 'bukan-tanggal',
            ]));

        $response->assertRedirect();
        $response->assertSessionHasErrors('date_from');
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

    private function createFinanceContext(string $visibility = 'admin_only'): array
    {
        $family = Family::factory()->create([
            'finance_visibility' => $visibility,
        ]);

        $owner = $this->addMember($family, 'owner');
        $admin = $this->addMember($family, 'admin');
        $member = $this->addMember($family, 'member');
        $otherMember = $this->addMember($family, 'member');

        $expenseCategory = FinanceCategory::factory()->expense()->create([
            'family_id' => $family->id,
        ]);

        $incomeCategory = FinanceCategory::factory()->income()->create([
            'family_id' => $family->id,
        ]);

        return compact(
            'family',
            'owner',
            'admin',
            'member',
            'otherMember',
            'expenseCategory',
            'incomeCategory'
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
        string $description,
        string $type = 'expense',
        int $amount = 10000,
        ?string $transactionDate = null
    ): Transaction {
        $category = $type === 'income'
            ? $context['incomeCategory']
            : $context['expenseCategory'];

        return Transaction::factory()->create([
            'family_id' => $context['family']->id,
            'category_id' => $category->id,
            'created_by' => $creator->id,
            'type' => $type,
            'amount' => $amount,
            'description' => $description,
            'transaction_date' => $transactionDate ?? now()->toDateString(),
        ]);
    }
}
