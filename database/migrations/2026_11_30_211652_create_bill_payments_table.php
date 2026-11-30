
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bill_id')
                ->constrained('bills')
                ->restrictOnDelete();

            $table->decimal('amount', 15, 2);
            $table->timestamp('paid_at');

            $table->foreignId('paid_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['bill_id', 'paid_at'],
                'bill_payments_bill_paid_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_payments');
    }
};
