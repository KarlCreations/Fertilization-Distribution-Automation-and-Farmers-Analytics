<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->nullable()->constrained('erp_trade_contracts')->nullOnDelete();
            $table->string('reference')->unique();
            $table->string('transport_mode');
            $table->string('origin');
            $table->string('destination');
            $table->date('estimated_arrival')->nullable();
            $table->decimal('cargo_quantity', 14, 2)->default(0);
            $table->string('status')->default('planned');
            $table->timestamps();
            $table->index(['status', 'estimated_arrival']);
        });

        Schema::create('erp_trade_compliance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->nullable()->constrained('erp_trade_contracts')->nullOnDelete();
            $table->string('document_type');
            $table->string('counterparty');
            $table->string('status')->default('pending');
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_trade_compliance_records');
        Schema::dropIfExists('erp_shipments');
    }
};
