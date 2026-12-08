<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'farmer_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('farmer_id')->nullable()->after('role')->constrained('erp_farmers')->nullOnDelete();
            });
        }
        DB::table('erp_roles')->updateOrInsert(['code' => 'farmer'], ['name' => 'Farmer', 'description' => 'Farmer portal account']);
    }

    public function down(): void
    {
        DB::table('erp_roles')->where('code', 'farmer')->delete();
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('farmer_id'));
    }
};
