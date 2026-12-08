<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('erp_expenses', function (Blueprint $table): void {
            $table->id();
            $table->date('expense_date');
            $table->string('category');
            $table->string('description');
            $table->string('vendor')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('status')->default('paid');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['expense_date', 'category']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('erp_expenses');
    }
};
