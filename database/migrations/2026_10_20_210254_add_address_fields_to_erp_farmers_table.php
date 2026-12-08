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
        Schema::table('erp_farmers', function (Blueprint $table): void {
            $table->string('house_address')->nullable()->after('phone');
            $table->string('barangay')->nullable()->after('house_address');
            $table->string('municipality')->nullable()->after('barangay');
            $table->string('province')->nullable()->after('municipality');
            $table->string('region')->nullable()->after('province');
            $table->string('postal_code', 20)->nullable()->after('region');
            $table->decimal('latitude', 10, 7)->nullable()->after('postal_code');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('erp_farmers', function (Blueprint $table): void {
            $table->dropColumn(['house_address', 'barangay', 'municipality', 'province', 'region', 'postal_code', 'latitude', 'longitude']);
        });
    }
};
