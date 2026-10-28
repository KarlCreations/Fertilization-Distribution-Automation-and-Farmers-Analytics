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
        Schema::table('erp_subsidy_cycles', function (Blueprint $table): void {
            $table->foreignId('commodity_id')->nullable()->after('name')->constrained('erp_commodities')->nullOnDelete();
            $table->decimal('available_qty', 14, 2)->default(0)->after('commodity_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('erp_subsidy_cycles', function (Blueprint $table): void {
            $table->dropForeign(['commodity_id']);
            $table->dropColumn(['commodity_id', 'available_qty']);
        });
    }
};
