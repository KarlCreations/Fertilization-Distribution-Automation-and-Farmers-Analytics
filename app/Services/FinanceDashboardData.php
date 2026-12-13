<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinanceDashboardData
{
    public function __construct(private CommodityUnitConverter $unitConverter) {}

    /**
     * Return financial measures and the most recent ERP records used by both finance pages.
     *
     * @return array{
     *     metrics: array{contractValue: float, activeContracts: int, allocatedKg: float, disbursedKg: float, remainingKg: float, salesRevenue: float, recordedSalesTotal: float, outstandingReceivables: float, outstandingSalesCount: int, totalExpenses: float, netPosition: float},
     *     quotaLedger: Collection,
     *     tradeContracts: Collection,
     *     financeAuditEvents: Collection, expenses: Collection
     * }
     */
    public function snapshot(): array
    {
        $allocatedKilogramsSql = $this->unitConverter->toKilogramsSql('erp_farmer_quotas.allocated_quantity', 'erp_commodities.unit');
        $disbursedKilogramsSql = $this->unitConverter->toKilogramsSql('erp_farmer_quotas.disbursed_quantity', 'erp_commodities.unit');
        $quotaTotals = DB::table('erp_farmer_quotas')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
            ->selectRaw("COALESCE(SUM({$allocatedKilogramsSql}), 0) AS allocated_kg")
            ->selectRaw("COALESCE(SUM({$disbursedKilogramsSql}), 0) AS disbursed_kg")
            ->first();

        $tradeTotals = DB::table('erp_trade_contracts')
            ->selectRaw('COALESCE(SUM(COALESCE(volume_quantity, 0) * COALESCE(price_per_unit, 0)), 0) AS contract_value')
            ->selectRaw("COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_contracts")
            ->first();

        $salesRevenue = (float) DB::table('erp_sales')
            ->whereNull('deleted_at')
            ->sum('total_amount');
        $outstandingSales = DB::table('erp_sales')
            ->whereNull('deleted_at')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereColumn('total_amount', '>', 'paid_amount')
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) AS outstanding_receivables')
            ->selectRaw('COUNT(*) AS outstanding_sales_count')
            ->first();
        $totalExpenses = (float) DB::table('erp_expenses')->sum('amount');

        $allocatedKg = (float) $quotaTotals->allocated_kg;
        $disbursedKg = (float) $quotaTotals->disbursed_kg;

        return [
            'metrics' => [
                'contractValue' => (float) $tradeTotals->contract_value,
                'activeContracts' => (int) $tradeTotals->active_contracts,
                'allocatedKg' => $allocatedKg,
                'disbursedKg' => $disbursedKg,
                'remainingKg' => $allocatedKg - $disbursedKg,
                'salesRevenue' => $salesRevenue,
                'recordedSalesTotal' => $salesRevenue,
                'outstandingReceivables' => (float) $outstandingSales->outstanding_receivables,
                'outstandingSalesCount' => (int) $outstandingSales->outstanding_sales_count,
                'totalExpenses' => $totalExpenses,
                'netPosition' => $salesRevenue - $totalExpenses,
            ],
            'quotaLedger' => DB::table('erp_farmer_quotas')
                ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->join('erp_subsidy_cycles', 'erp_subsidy_cycles.id', '=', 'erp_farmer_quotas.subsidy_cycle_id')
                ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                ->orderByDesc('erp_farmer_quotas.id')
                ->limit(200)
                ->get([
                    'erp_farmer_quotas.id',
                    'erp_farmers.full_name AS farmer_name',
                    'erp_commodities.name AS commodity_name',
                    'erp_commodities.unit',
                    'erp_subsidy_cycles.name AS cycle_name',
                    'erp_subsidy_cycles.fiscal_period',
                    'erp_zones.name AS zone_name',
                    'erp_farmer_quotas.allocated_quantity',
                    'erp_farmer_quotas.disbursed_quantity',
                ]),
            'tradeContracts' => DB::table('erp_trade_contracts')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                ->orderByDesc('erp_trade_contracts.id')
                ->limit(200)
                ->get([
                    'erp_trade_contracts.id',
                    'erp_trade_contracts.contract_ref',
                    'erp_trade_contracts.contract_type',
                    'erp_trade_contracts.status',
                    'erp_trade_contracts.volume_quantity',
                    'erp_trade_contracts.price_per_unit',
                    'erp_trade_contracts.counterparty',
                    'erp_commodities.name AS commodity_name',
                    'erp_commodities.unit',
                ])
                ->map(fn (object $contract): object => (object) [
                    ...((array) $contract),
                    'contract_value' => (float) ($contract->volume_quantity ?? 0) * (float) ($contract->price_per_unit ?? 0),
                ]),
            'financeAuditEvents' => DB::table('erp_audit_events')
                ->leftJoin('users', 'users.id', '=', 'erp_audit_events.user_id')
                ->where('erp_audit_events.module', 'finance')
                ->orderByDesc('erp_audit_events.id')
                ->limit(200)
                ->get([
                    'erp_audit_events.id',
                    'erp_audit_events.action',
                    'erp_audit_events.target_type',
                    'erp_audit_events.target_id',
                    'erp_audit_events.payload',
                    'erp_audit_events.created_at',
                    'users.name AS user_name',
                ]),
            'expenses' => DB::table('erp_expenses')
                ->latest('expense_date')
                ->latest('id')
                ->limit(200)
                ->get(['id', 'expense_date', 'category', 'description', 'vendor', 'amount', 'status', 'notes']),
        ];
    }
}
