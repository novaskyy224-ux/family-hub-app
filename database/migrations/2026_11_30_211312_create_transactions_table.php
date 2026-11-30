
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('family_id')
                ->constrained('families')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('finance_categories')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('type', 20);
            $table->decimal('amount', 15, 2);
            $table->text('description')->nullable();
            $table->date('transaction_date');

            $table->timestamps();

            $table->index(
                ['family_id', 'transaction_date'],
                'transactions_family_date_index'
            );

            $table->index(
                ['family_id', 'type'],
                'transactions_family_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
