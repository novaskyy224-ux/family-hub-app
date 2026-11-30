
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();

            $table->foreignId('family_id')
                ->constrained('families')
                ->cascadeOnDelete();

            $table->string('title', 150);
            $table->decimal('amount', 15, 2);
            $table->date('due_date');
            $table->string('recurrence', 30)->nullable();
            $table->string('status', 20)->default('unpaid');

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(
                ['family_id', 'due_date'],
                'bills_family_due_date_index'
            );

            $table->index(
                ['family_id', 'status'],
                'bills_family_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
