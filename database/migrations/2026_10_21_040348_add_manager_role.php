<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('erp_roles')->updateOrInsert(
            ['code' => 'manager'],
            [
                'name' => 'Manager',
                'description' => 'Manager access to executive operational overview and read-only performance information.',
            ],
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('erp_roles')->where('code', 'manager')->delete();
    }
};
