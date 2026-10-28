<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('erp_field_activities', function (Blueprint $table): void {
            $table->string('lot_title')->nullable()->after('activity_type');
            $table->string('farm_photo_path')->nullable()->after('lot_title');
            $table->string('crop_type')->nullable()->after('farm_photo_path');
            $table->decimal('farm_area_hectares', 10, 2)->nullable()->after('crop_type');
            $table->decimal('farm_latitude', 10, 7)->nullable()->after('farm_area_hectares');
            $table->decimal('farm_longitude', 10, 7)->nullable()->after('farm_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('erp_field_activities', function (Blueprint $table): void {
            $table->dropColumn(['lot_title', 'farm_photo_path', 'crop_type', 'farm_area_hectares', 'farm_latitude', 'farm_longitude']);
        });
    }
};
