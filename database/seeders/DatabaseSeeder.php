<?php

namespace Database\Seeders;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed demo data for FamilyHub.
     */
    public function run(): void
    {
        // 1. Create demo users.
        $owner = User::firstOrCreate(
            ['email' => 'owner@familyhub.test'],
            [
                'name' => 'Demo Owner',
                'password' => Hash::make('password'),
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@familyhub.test'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('password'),
            ]
        );

        $memberOne = User::firstOrCreate(
            ['email' => 'member1@familyhub.test'],
            [
                'name' => 'Demo Member One',
                'password' => Hash::make('password'),
            ]
        );

        $memberTwo = User::firstOrCreate(
            ['email' => 'member2@familyhub.test'],
            [
                'name' => 'Demo Member Two',
                'password' => Hash::make('password'),
            ]
        );

        // 2. Create demo family.
        $family = Family::firstOrCreate(
            [
                'name' => 'Keluarga Demo',
                'created_by' => $owner->id,
            ],
            [
                'description' => 'Keluarga untuk pengujian aplikasi FamilyHub.',
                'finance_visibility' => 'admin_only',
            ]
        );

        // 3. Register family members.
        $members = [
            [$owner, 'owner'],
            [$admin, 'admin'],
            [$memberOne, 'member'],
            [$memberTwo, 'member'],
        ];

        foreach ($members as [$user, $role]) {
            FamilyMember::firstOrCreate(
                [
                    'family_id' => $family->id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => $role,
                    'status' => 'active',
                    'joined_at' => now(),
                ]
            );
        }

        // 4. Create finance categories.
        $incomeCategory = FinanceCategory::firstOrCreate(
            [
                'family_id' => $family->id,
                'name' => 'Pemasukan',
            ],
            [
                'type' => 'income',
            ]
        );

        $expenseCategory = FinanceCategory::firstOrCreate(
            [
                'family_id' => $family->id,
                'name' => 'Pengeluaran',
            ],
            [
                'type' => 'expense',
            ]
        );

        // 5. Create demo transactions.
        Transaction::firstOrCreate(
            [
                'family_id' => $family->id,
                'description' => 'Gaji bulanan',
            ],
            [
                'category_id' => $incomeCategory->id,
                'created_by' => $owner->id,
                'type' => 'income',
                'amount' => 5000000,
                'transaction_date' => now()->subDays(5)->toDateString(),
            ]
        );

        Transaction::firstOrCreate(
            [
                'family_id' => $family->id,
                'description' => 'Belanja kebutuhan rumah',
            ],
            [
                'category_id' => $expenseCategory->id,
                'created_by' => $memberOne->id,
                'type' => 'expense',
                'amount' => 350000,
                'transaction_date' => now()->subDays(2)->toDateString(),
            ]
        );

        // 6. Create demo bills.
        $electricityBill = Bill::firstOrCreate(
            [
                'family_id' => $family->id,
                'title' => 'Tagihan Listrik',
            ],
            [
                'amount' => 500000,
                'due_date' => now()->addDays(5)->toDateString(),
                'recurrence' => 'monthly',
                'status' => 'unpaid',
                'assigned_to' => $memberOne->id,
                'created_by' => $owner->id,
            ]
        );

        Bill::firstOrCreate(
            [
                'family_id' => $family->id,
                'title' => 'Tagihan Internet',
            ],
            [
                'amount' => 300000,
                'due_date' => now()->addDays(10)->toDateString(),
                'recurrence' => 'monthly',
                'status' => 'unpaid',
                'assigned_to' => $memberTwo->id,
                'created_by' => $owner->id,
            ]
        );

        // 7. Create partial bill payment.
        BillPayment::firstOrCreate(
            [
                'bill_id' => $electricityBill->id,
                'notes' => 'Pembayaran sebagian tagihan listrik.',
            ],
            [
                'amount' => 200000,
                'paid_at' => now(),
                'paid_by' => $admin->id,
            ]
        );
    }
}
