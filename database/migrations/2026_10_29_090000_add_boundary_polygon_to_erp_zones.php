<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('erp_zones', function (Blueprint $table): void {
            $table->json('boundary_polygon')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('erp_zones', function (Blueprint $table): void {
            $table->dropColumn('boundary_polygon');
        });
    }
};
