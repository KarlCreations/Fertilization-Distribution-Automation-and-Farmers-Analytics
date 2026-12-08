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
        Schema::table('erp_stock_levels', function (Blueprint $table): void {
            $table->decimal('out_of_stock_threshold', 14, 2)->default(0)->after('reorder_point');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('erp_stock_levels', function (Blueprint $table): void {
            $table->dropColumn('out_of_stock_threshold');
        });
    }
};
