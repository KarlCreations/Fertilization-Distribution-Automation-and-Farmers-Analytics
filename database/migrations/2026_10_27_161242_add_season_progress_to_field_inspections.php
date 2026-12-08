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
        Schema::table('erp_field_activities', function (Blueprint $table): void {
            $table->unsignedTinyInteger('season_progress')->nullable()->after('result');
        });

        Schema::table('erp_field_activity_edit_requests', function (Blueprint $table): void {
            $table->unsignedTinyInteger('season_progress')->nullable()->after('result');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('erp_field_activity_edit_requests', function (Blueprint $table): void {
            $table->dropColumn('season_progress');
        });

        Schema::table('erp_field_activities', function (Blueprint $table): void {
            $table->dropColumn('season_progress');
        });
    }
};
