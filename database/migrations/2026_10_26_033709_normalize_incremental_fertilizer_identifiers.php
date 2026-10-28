<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $fertilizers = DB::table('erp_commodities')->where('category', 'fertilizer')->orderBy('id')->get(['id']);
            foreach ($fertilizers as $index => $fertilizer) {
                DB::table('erp_commodities')->where('id', $fertilizer->id)->update(['sku' => sprintf('FERT-%03d', $index + 1)]);
            }

            $contracts = DB::table('erp_trade_contracts')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                ->where('erp_commodities.category', 'fertilizer')
                ->orderBy('erp_trade_contracts.id')
                ->get(['erp_trade_contracts.id']);
            foreach ($contracts as $index => $contract) {
                DB::table('erp_trade_contracts')->where('id', $contract->id)->update(['contract_ref' => sprintf('FERT-CON-%03d', $index + 1)]);
            }
        });
    }

    public function down(): void
    {
        // Identifier normalization is intentionally not reversed because references may be exported.
    }
};
