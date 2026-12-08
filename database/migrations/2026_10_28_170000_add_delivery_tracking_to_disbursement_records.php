<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('erp_disbursement_records', function (Blueprint $table): void {
            $table->string('delivery_status')->default('pending')->after('quantity');
            $table->string('delivery_reference')->nullable()->after('delivery_status');
            $table->timestamp('delivered_at')->nullable()->after('delivery_reference');
            $table->text('delivery_notes')->nullable()->after('delivered_at');
            $table->index('delivery_status');
        });
    }

    public function down(): void
    {
        Schema::table('erp_disbursement_records', function (Blueprint $table): void {
            $table->dropIndex(['delivery_status']);
            $table->dropColumn(['delivery_status', 'delivery_reference', 'delivered_at', 'delivery_notes']);
        });
    }
};
