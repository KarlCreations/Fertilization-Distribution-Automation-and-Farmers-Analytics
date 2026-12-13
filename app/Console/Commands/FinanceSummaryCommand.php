<?php

namespace App\Console\Commands;

use App\Services\CommodityUnitConverter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FinanceSummaryCommand extends Command
{
    protected $signature = 'finance:summary';

    protected $description = 'Display a summary of current ERP finance records';

    public function handle(CommodityUnitConverter $unitConverter): int
    {
        $allocatedKilogramsSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.allocated_quantity', 'erp_commodities.unit');
        $disbursedKilogramsSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.disbursed_quantity', 'erp_commodities.unit');
        $quotaTotals = DB::table('erp_farmer_quotas')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
            ->selectRaw("COALESCE(SUM({$allocatedKilogramsSql}), 0) AS allocated_kg")
            ->selectRaw("COALESCE(SUM({$disbursedKilogramsSql}), 0) AS disbursed_kg")
            ->first();

        $contractTotals = DB::table('erp_trade_contracts')
            ->selectRaw('COALESCE(SUM(COALESCE(volume_quantity, 0) * COALESCE(price_per_unit, 0)), 0) AS contract_value')
            ->selectRaw("COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_contracts")
            ->first();

        $this->table(
            ['Finance measure', 'Current value'],
            [
                ['Recorded trade value (currency unspecified)', number_format((float) $contractTotals->contract_value, 2)],
                ['Active contracts', number_format((int) $contractTotals->active_contracts)],
                ['Quota allocated (Kg equivalent)', number_format((float) $quotaTotals->allocated_kg, 2).' Kg'],
                ['Quota disbursed (Kg equivalent)', number_format((float) $quotaTotals->disbursed_kg, 2).' Kg'],
                ['Quota remaining (Kg equivalent)', number_format((float) $quotaTotals->allocated_kg - (float) $quotaTotals->disbursed_kg, 2).' Kg'],
            ],
        );

        return self::SUCCESS;
    }
}
