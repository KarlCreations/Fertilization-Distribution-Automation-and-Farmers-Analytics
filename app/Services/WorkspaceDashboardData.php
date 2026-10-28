<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WorkspaceDashboardData
{
    /**
     * @return array{metrics: list<array{label: string, value: int|float|string}>, records: list<array{name: string, detail: string, status: string, value: int|float|string}>}
     */
    public function forRole(string $role): array
    {
        return match ($role) {
            'subsidy' => [
                'roleCharts' => [
                    'categoryTitle' => 'Farmer verification status',
                    'activityTitle' => 'Quota disbursement by zone',
                    'activityUnit' => 'MT',
                    'categoryBreakdown' => DB::table('erp_farmers')
                        ->selectRaw("COALESCE(status, 'unclassified') as label, COUNT(*) as value")
                        ->groupBy('status')
                        ->orderBy('status')
                        ->get()
                        ->map(fn (object $item): array => ['label' => str_replace('_', ' ', $item->label), 'value' => (float) $item->value])
                        ->all(),
                    'activityBreakdown' => DB::table('erp_farmer_quotas')
                        ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                        ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                        ->selectRaw("COALESCE(erp_zones.name, 'Unassigned') as label, SUM(erp_farmer_quotas.disbursed_quantity) as value")
                        ->groupBy('erp_zones.id', 'erp_zones.name')
                        ->orderByDesc('value')
                        ->limit(6)
                        ->get()
                        ->map(fn (object $item): array => ['label' => $item->label, 'value' => (float) $item->value])
                        ->all(),
                ],
                'metrics' => [
                    ['label' => 'Registered farmers', 'value' => DB::table('erp_farmers')->count()],
                    ['label' => 'Verification queue', 'value' => DB::table('erp_farmers')->where('status', 'pending_verification')->count()],
                    ['label' => 'Active quota records', 'value' => DB::table('erp_farmer_quotas')->count()],
                    ['label' => 'Fertilizer disbursed', 'value' => DB::table('erp_farmer_quotas')->sum('disbursed_quantity').' MT'],
                ],
                'dashboardData' => [
                    'customMetrics' => [
                        ['label' => 'Allocated fertilizer', 'value' => (float) DB::table('erp_farmer_quotas')->sum('allocated_quantity'), 'suffix' => ' MT'],
                        ['label' => 'Disbursed fertilizer', 'value' => (float) DB::table('erp_farmer_quotas')->sum('disbursed_quantity'), 'suffix' => ' MT'],
                        ['label' => 'Fulfillment rate', 'value' => $this->fulfillmentRate(), 'suffix' => '%'],
                        ['label' => 'Pending quotas', 'value' => DB::table('erp_farmer_quotas')->whereColumn('disbursed_quantity', '<', 'allocated_quantity')->count(), 'suffix' => ''],
                    ],
                    'alerts' => $this->distributionAlerts(),
                ],
                'records' => DB::table('erp_farmers')
                    ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                    ->latest('erp_farmers.id')
                    ->limit(8)
                    ->get([
                        'erp_farmers.full_name as name',
                        'erp_farmers.national_id as detail',
                        'erp_farmers.status',
                        'erp_zones.name as zone_name',
                    ])
                    ->map(fn (object $farmer): array => [
                        'name' => $farmer->name,
                        'detail' => $farmer->detail.' · '.($farmer->zone_name ?? 'No zone'),
                        'status' => str_replace('_', ' ', $farmer->status),
                        'value' => $farmer->status,
                    ])
                    ->all(),
            ],
            'field_operations' => [
                'roleCharts' => [
                    'categoryTitle' => 'Field activity status',
                    'activityTitle' => 'Activities by zone',
                    'activityUnit' => 'activities',
                    'categoryBreakdown' => DB::table('erp_field_activities')
                        ->selectRaw("COALESCE(status, 'unclassified') as label, COUNT(*) as value")
                        ->groupBy('status')->orderBy('status')->get()
                        ->map(fn (object $item): array => ['label' => str_replace('_', ' ', $item->label), 'value' => (float) $item->value])->all(),
                    'activityBreakdown' => DB::table('erp_field_activities')
                        ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_field_activities.zone_id')
                        ->selectRaw("COALESCE(erp_zones.name, 'Unassigned') as label, COUNT(*) as value")
                        ->groupBy('erp_zones.id', 'erp_zones.name')->orderByDesc('value')->limit(6)->get()
                        ->map(fn (object $item): array => ['label' => $item->label, 'value' => (float) $item->value])->all(),
                ],
                'metrics' => [
                    ['label' => 'Field activities', 'value' => DB::table('erp_field_activities')->count()],
                    ['label' => 'Pending visits', 'value' => DB::table('erp_field_activities')->where('status', 'pending')->count()],
                    ['label' => 'Active field staff', 'value' => $this->activeFieldStaffCount()],
                    ['label' => 'Completed visits', 'value' => DB::table('erp_field_activities')->where('status', 'completed')->count()],
                ],
                'dashboardData' => [
                    'customMetrics' => [
                        ['label' => "Today's field activities", 'value' => DB::table('erp_field_activities')->whereDate('scheduled_at', now()->toDateString())->count(), 'suffix' => ''],
                        ['label' => 'Pending visits', 'value' => DB::table('erp_field_activities')->where('status', 'pending')->count(), 'suffix' => ''],
                        ['label' => 'In-progress visits', 'value' => DB::table('erp_field_activities')->where('status', 'in_progress')->count(), 'suffix' => ''],
                        ['label' => 'Active field staff', 'value' => $this->activeFieldStaffCount(), 'suffix' => ''],
                    ],
                    'alerts' => DB::table('erp_field_activities')
                        ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_field_activities.farmer_id')
                        ->whereIn('erp_field_activities.status', ['pending', 'in_progress'])
                        ->where(function ($query): void {
                            $query->whereNull('erp_field_activities.assigned_employee_id')
                                ->orWhere(fn ($overdue) => $overdue->whereNotNull('erp_field_activities.scheduled_at')->where('erp_field_activities.scheduled_at', '<', now()));
                        })
                        ->orderBy('erp_field_activities.scheduled_at')->limit(8)
                        ->get(['erp_farmers.full_name as farmer_name', 'erp_field_activities.status', 'erp_field_activities.assigned_employee_id'])
                        ->map(fn (object $activity): array => [
                            'title' => $activity->assigned_employee_id === null ? 'Unassigned field activity' : 'Overdue field activity',
                            'detail' => $activity->farmer_name.' · '.str_replace('_', ' ', $activity->status),
                            'tone' => $activity->assigned_employee_id === null ? 'warning' : 'critical',
                        ])->all(),
                ],
                'records' => DB::table('erp_field_activities')
                    ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_field_activities.farmer_id')
                    ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_field_activities.zone_id')
                    ->latest('erp_field_activities.id')->limit(8)
                    ->get(['erp_farmers.full_name as name', 'erp_field_activities.activity_type as detail', 'erp_field_activities.status', 'erp_zones.name as zone_name'])
                    ->map(fn (object $activity): array => ['name' => $activity->name, 'detail' => str_replace('_', ' ', $activity->detail).' · '.($activity->zone_name ?? 'No zone'), 'status' => $activity->status, 'value' => $activity->status])->all(),
            ],
            'inventory' => [
                'inventoryCharts' => [
                    'monthlyInventoryActivity' => $this->monthlyInventoryActivity(),
                    'statusBreakdown' => DB::table('erp_stock_levels')
                        ->selectRaw("COALESCE(status, 'unclassified') as status, COUNT(*) as count")
                        ->groupBy('status')
                        ->orderBy('status')
                        ->get()
                        ->map(fn (object $status): array => [
                            'status' => $status->status,
                            'count' => (int) $status->count,
                        ])
                        ->all(),
                    'commodityOnHand' => DB::table('erp_stock_levels')
                        ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                        ->groupBy('erp_commodities.id', 'erp_commodities.name')
                        ->selectRaw('erp_commodities.name as name, SUM(erp_stock_levels.on_hand_quantity) as quantity')
                        ->orderByDesc('quantity')
                        ->limit(6)
                        ->get()
                        ->map(fn (object $stock): array => [
                            'name' => $stock->name,
                            'quantity' => (float) $stock->quantity,
                        ])
                        ->all(),
                    'depotUtilization' => DB::table('erp_depots')
                        ->leftJoin('erp_stock_levels', 'erp_stock_levels.depot_id', '=', 'erp_depots.id')
                        ->groupBy('erp_depots.id', 'erp_depots.name', 'erp_depots.capacity_mt')
                        ->selectRaw('erp_depots.name as name, COALESCE(SUM(erp_stock_levels.on_hand_quantity), 0) as onHand, COALESCE(erp_depots.capacity_mt, 0) as capacity')
                        ->orderByDesc('onHand')
                        ->limit(6)
                        ->get()
                        ->map(function (object $depot): array {
                            $onHand = (float) $depot->onHand;
                            $capacity = (float) $depot->capacity;

                            return [
                                'name' => $depot->name,
                                'onHand' => $onHand,
                                'capacity' => $capacity,
                                'utilization' => $capacity > 0 ? round(($onHand * 100) / $capacity, 1) : null,
                            ];
                        })
                        ->all(),
                    'replenishmentWatchlist' => DB::table('erp_stock_levels')
                        ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                        ->join('erp_depots', 'erp_depots.id', '=', 'erp_stock_levels.depot_id')
                        ->where(function ($query): void {
                            $query->whereIn('erp_stock_levels.status', ['out_of_stock', 'reorder_due'])
                                ->orWhere('erp_stock_levels.runway_days', '<=', 30);
                        })
                        ->orderByRaw("CASE erp_stock_levels.status WHEN 'out_of_stock' THEN 0 WHEN 'reorder_due' THEN 1 ELSE 2 END")
                        ->orderBy('erp_stock_levels.runway_days')
                        ->limit(5)
                        ->get([
                            'erp_commodities.name as name',
                            'erp_depots.name as depot',
                            'erp_stock_levels.status',
                            'erp_stock_levels.runway_days as runwayDays',
                            'erp_stock_levels.on_hand_quantity as onHand',
                        ])
                        ->map(fn (object $stock): array => [
                            'name' => $stock->name,
                            'depot' => $stock->depot,
                            'status' => $stock->status ?? 'available',
                            'runwayDays' => $stock->runwayDays === null ? null : (int) $stock->runwayDays,
                            'onHand' => (float) $stock->onHand,
                        ])
                        ->all(),
                ],
                'metrics' => [
                    ['label' => 'Stock on hand', 'value' => DB::table('erp_stock_levels')->sum('on_hand_quantity').' MT'],
                    ['label' => 'Depots', 'value' => DB::table('erp_depots')->count()],
                    ['label' => 'Reorder alerts', 'value' => DB::table('erp_stock_levels')->where('status', 'reorder_due')->count()],
                    ['label' => 'Stock batches', 'value' => DB::table('erp_stock_batches')->count()],
                ],
                'dashboardData' => [
                    'customMetrics' => [
                        ['label' => 'Fertilizer stock', 'value' => (float) DB::table('erp_stock_levels')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')->where('erp_commodities.category', 'fertilizer')->sum('on_hand_quantity'), 'suffix' => ' MT'],
                        ['label' => 'Restocking queue', 'value' => DB::table('erp_stock_levels')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')->where('erp_commodities.category', 'fertilizer')->where('erp_stock_levels.status', 'reorder_due')->count(), 'suffix' => ''],
                        ['label' => 'Distribution fulfillment', 'value' => $this->fulfillmentRate(), 'suffix' => '%'],
                        ['label' => 'Out of stock', 'value' => DB::table('erp_stock_levels')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')->where('erp_commodities.category', 'fertilizer')->where('erp_stock_levels.status', 'out_of_stock')->count(), 'suffix' => ''],
                    ],
                    'alerts' => $this->inventoryAlerts(),
                    'monthlyDemand' => DB::table('erp_sales')
                        ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_sales.commodity_id')
                        ->leftJoinSub(
                            DB::table('erp_stock_levels')
                                ->selectRaw('commodity_id, SUM(on_hand_quantity) as on_hand_quantity')
                                ->groupBy('commodity_id'),
                            'stock_summary',
                            'stock_summary.commodity_id',
                            '=',
                            'erp_commodities.id',
                        )
                        ->where('erp_commodities.category', 'fertilizer')
                        ->whereBetween('erp_sales.sale_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                        ->groupBy('erp_commodities.id', 'erp_commodities.name')
                        ->orderByDesc('demand_quantity')
                        ->limit(10)
                        ->get([
                            'erp_commodities.name',
                            DB::raw('SUM(erp_sales.quantity) as demand_quantity'),
                            DB::raw('COALESCE(stock_summary.on_hand_quantity, 0) as on_hand_quantity'),
                        ])
                        ->map(fn (object $demand): array => [
                            'name' => $demand->name,
                            'demandQuantity' => (float) $demand->demand_quantity,
                            'onHandQuantity' => (float) $demand->on_hand_quantity,
                            'status' => (float) $demand->on_hand_quantity <= (float) $demand->demand_quantity ? 'Reorder recommended' : 'Monitor demand',
                        ])
                        ->all(),
                ],
                'records' => DB::table('erp_stock_levels')
                    ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                    ->join('erp_depots', 'erp_depots.id', '=', 'erp_stock_levels.depot_id')
                    ->join('erp_stock_batches', 'erp_stock_batches.id', '=', 'erp_stock_levels.batch_id')
                    ->latest('erp_stock_levels.id')
                    ->limit(8)
                    ->get([
                        'erp_commodities.name as name',
                        'erp_stock_batches.lot_number as detail',
                        'erp_stock_levels.status',
                        'erp_stock_levels.on_hand_quantity as value',
                        'erp_depots.name as depot_name',
                    ])
                    ->map(fn (object $stock): array => [
                        'name' => $stock->name,
                        'detail' => $stock->detail.' · '.$stock->depot_name,
                        'status' => $stock->status ?? 'available',
                        'value' => $stock->value.' MT',
                    ])
                    ->all(),
            ],
            'sales' => [
                'roleCharts' => [
                    'categoryTitle' => 'Contract pipeline',
                    'activityTitle' => 'Trade volume by commodity',
                    'activityUnit' => 'MT',
                    'categoryBreakdown' => DB::table('erp_trade_contracts')
                        ->selectRaw("COALESCE(status, 'unclassified') as label, COUNT(*) as value")
                        ->groupBy('status')
                        ->orderBy('status')
                        ->get()
                        ->map(fn (object $item): array => ['label' => str_replace('_', ' ', $item->label), 'value' => (float) $item->value])
                        ->all(),
                    'activityBreakdown' => DB::table('erp_trade_contracts')
                        ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                        ->selectRaw('erp_commodities.name as label, SUM(erp_trade_contracts.volume_quantity) as value')
                        ->groupBy('erp_commodities.id', 'erp_commodities.name')
                        ->orderByDesc('value')
                        ->limit(6)
                        ->get()
                        ->map(fn (object $item): array => ['label' => $item->label, 'value' => (float) $item->value])
                        ->all(),
                ],
                'metrics' => [
                    ['label' => 'Trade contracts', 'value' => DB::table('erp_trade_contracts')->count()],
                    ['label' => 'Active contracts', 'value' => DB::table('erp_trade_contracts')->where('status', 'active')->count()],
                    ['label' => 'Contract volume', 'value' => DB::table('erp_trade_contracts')->sum('volume_quantity').' MT'],
                    ['label' => 'Trade value', 'value' => DB::table('erp_trade_contracts')->selectRaw('COALESCE(SUM(volume_quantity * price_per_unit), 0) AS total')->value('total')],
                ],
                'records' => DB::table('erp_trade_contracts')
                    ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                    ->latest('erp_trade_contracts.id')
                    ->limit(8)
                    ->get([
                        'erp_trade_contracts.contract_ref as name',
                        'erp_trade_contracts.counterparty as detail',
                        'erp_trade_contracts.status',
                        'erp_trade_contracts.volume_quantity as value',
                        'erp_commodities.name as commodity_name',
                    ])
                    ->map(fn (object $contract): array => [
                        'name' => $contract->name,
                        'detail' => ($contract->detail ?? 'No counterparty').' · '.$contract->commodity_name,
                        'status' => $contract->status,
                        'value' => ($contract->value ?? 0).' MT',
                    ])
                    ->all(),
            ],
            'finance' => [
                'roleCharts' => [
                    'categoryTitle' => 'Contract mix',
                    'activityTitle' => 'Committed value by commodity',
                    'activityUnit' => '$',
                    'categoryBreakdown' => DB::table('erp_trade_contracts')
                        ->selectRaw("COALESCE(status, 'unclassified') as label, COUNT(*) as value")
                        ->groupBy('status')
                        ->orderBy('status')
                        ->get()
                        ->map(fn (object $item): array => ['label' => str_replace('_', ' ', $item->label), 'value' => (float) $item->value])
                        ->all(),
                    'activityBreakdown' => DB::table('erp_trade_contracts')
                        ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                        ->selectRaw('erp_commodities.name as label, SUM(erp_trade_contracts.volume_quantity * erp_trade_contracts.price_per_unit) as value')
                        ->groupBy('erp_commodities.id', 'erp_commodities.name')
                        ->orderByDesc('value')
                        ->limit(6)
                        ->get()
                        ->map(fn (object $item): array => ['label' => $item->label, 'value' => (float) $item->value])
                        ->all(),
                ],
                'metrics' => [
                    ['label' => 'Committed trade value', 'value' => DB::table('erp_trade_contracts')->selectRaw('COALESCE(SUM(volume_quantity * price_per_unit), 0) AS total')->value('total')],
                    ['label' => 'Fertilizer allocated', 'value' => DB::table('erp_farmer_quotas')->sum('allocated_quantity').' MT'],
                    ['label' => 'Fertilizer disbursed', 'value' => DB::table('erp_farmer_quotas')->sum('disbursed_quantity').' MT'],
                    ['label' => 'Trade contracts', 'value' => DB::table('erp_trade_contracts')->count()],
                ],
                'records' => DB::table('erp_trade_contracts')
                    ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                    ->latest('erp_trade_contracts.id')
                    ->limit(8)
                    ->get([
                        'erp_trade_contracts.contract_ref as name',
                        'erp_trade_contracts.counterparty as detail',
                        'erp_trade_contracts.status',
                        'erp_trade_contracts.volume_quantity as value',
                        'erp_commodities.name as commodity_name',
                    ])
                    ->map(fn (object $contract): array => [
                        'name' => $contract->name,
                        'detail' => ($contract->detail ?? 'No counterparty').' · '.$contract->commodity_name,
                        'status' => $contract->status,
                        'value' => ($contract->value ?? 0).' MT',
                    ])
                    ->all(),
            ],
            'hr' => [
                'roleCharts' => [
                    'categoryTitle' => 'Workforce status',
                    'activityTitle' => 'Employees by department',
                    'activityUnit' => 'staff',
                    'categoryBreakdown' => DB::table('erp_employees')
                        ->selectRaw("CASE WHEN is_active = 1 THEN 'active' ELSE 'inactive' END as label, COUNT(*) as value")
                        ->groupBy('is_active')
                        ->orderBy('is_active')
                        ->get()
                        ->map(fn (object $item): array => ['label' => $item->label, 'value' => (float) $item->value])
                        ->all(),
                    'activityBreakdown' => DB::table('erp_employees')
                        ->selectRaw("COALESCE(department, 'Unassigned') as label, COUNT(*) as value")
                        ->groupBy('department')
                        ->orderByDesc('value')
                        ->limit(6)
                        ->get()
                        ->map(fn (object $item): array => ['label' => $item->label, 'value' => (float) $item->value])
                        ->all(),
                ],
                'metrics' => [
                    ['label' => 'Active workforce', 'value' => DB::table('erp_employees')->where('is_active', true)->count()],
                    ['label' => 'Total employees', 'value' => DB::table('erp_employees')->count()],
                    ['label' => 'Field assignments', 'value' => DB::table('erp_employees')->whereNotNull('zone_id')->count()],
                    ['label' => 'HR audit events', 'value' => DB::table('erp_audit_events')->where('module', 'hr')->count()],
                ],
                'records' => DB::table('erp_employees')
                    ->join('users', 'users.id', '=', 'erp_employees.user_id')
                    ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_employees.zone_id')
                    ->latest('erp_employees.id')
                    ->limit(8)
                    ->get([
                        'users.name',
                        'erp_employees.employee_code as detail',
                        'erp_employees.is_active',
                        'erp_employees.position',
                        'erp_zones.name as zone_name',
                    ])
                    ->map(fn (object $employee): array => [
                        'name' => $employee->name,
                        'detail' => $employee->detail.' · '.($employee->zone_name ?? 'No zone assigned'),
                        'status' => $employee->is_active ? 'active' : 'inactive',
                        'value' => $employee->position ?? 'Position unassigned',
                    ])
                    ->all(),
            ],
            default => [
                'metrics' => [],
                'records' => [],
            ],
        };
    }

    /**
     * @return list<array{month: string, label: string, transfers: float, reconciliationVariance: float}>
     */
    private function monthlyInventoryActivity(): array
    {
        $months = [];
        $firstMonth = now()->startOfMonth()->subMonths(5);

        foreach (range(0, 5) as $monthOffset) {
            $month = $firstMonth->copy()->addMonths($monthOffset);
            $monthKey = $month->format('Y-m');

            $months[$monthKey] = [
                'month' => $monthKey,
                'label' => $month->format("M 'y"),
                'transfers' => 0.0,
                'reconciliationVariance' => 0.0,
            ];
        }

        DB::table('erp_audit_events')
            ->where('module', 'inventory')
            ->whereIn('action', ['transferred', 'reconciled'])
            ->where('created_at', '>=', $firstMonth->toDateTimeString())
            ->orderBy('id')
            ->chunkById(500, function ($events) use (&$months): void {
                foreach ($events as $event) {
                    $monthKey = Carbon::parse($event->created_at)->format('Y-m');

                    if (! isset($months[$monthKey])) {
                        continue;
                    }

                    $payload = json_decode($event->payload ?? '{}', true, 512, JSON_THROW_ON_ERROR);

                    if ($event->action === 'transferred') {
                        $months[$monthKey]['transfers'] += (float) ($payload['quantity'] ?? 0);
                    } else {
                        $months[$monthKey]['reconciliationVariance'] += (float) ($payload['variance_qty'] ?? 0);
                    }
                }
            });

        return array_values($months);
    }

    private function activeFieldStaffCount(): int
    {
        return DB::table('erp_employees')
            ->join('users', 'users.id', '=', 'erp_employees.user_id')
            ->whereIn('users.role', ['field_operations', 'field_operations_staff'])
            ->where('erp_employees.is_active', true)
            ->count();
    }

    /**
     * @return list<array{title: string, detail: string, tone: string}>
     */
    private function inventoryAlerts(): array
    {
        return DB::table('erp_stock_levels')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
            ->join('erp_depots', 'erp_depots.id', '=', 'erp_stock_levels.depot_id')
            ->where('erp_commodities.category', 'fertilizer')
            ->whereIn('erp_stock_levels.status', ['out_of_stock', 'reorder_due'])
            ->orderByRaw("CASE erp_stock_levels.status WHEN 'out_of_stock' THEN 0 ELSE 1 END")
            ->orderBy('erp_stock_levels.runway_days')
            ->limit(6)
            ->get([
                'erp_commodities.name as commodity_name',
                'erp_depots.name as depot_name',
                'erp_stock_levels.status',
                'erp_stock_levels.runway_days',
            ])
            ->map(fn (object $item): array => [
                'title' => $item->status === 'out_of_stock' ? 'Stockout risk' : 'Reorder required',
                'detail' => $item->commodity_name.' at '.$item->depot_name.' · '.($item->runway_days ?? 'No').' runway days',
                'tone' => $item->status === 'out_of_stock' ? 'critical' : 'warning',
            ])
            ->all();
    }

    /**
     * @return list<array{title: string, detail: string, tone: string}>
     */
    private function distributionAlerts(): array
    {
        return DB::table('erp_farmer_quotas')
            ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
            ->whereColumn('erp_farmer_quotas.disbursed_quantity', '<', 'erp_farmer_quotas.allocated_quantity')
            ->orderByDesc(DB::raw('erp_farmer_quotas.allocated_quantity - erp_farmer_quotas.disbursed_quantity'))
            ->limit(6)
            ->get([
                'erp_farmers.full_name as farmer_name',
                'erp_farmer_quotas.allocated_quantity',
                'erp_farmer_quotas.disbursed_quantity',
            ])
            ->map(fn (object $item): array => [
                'title' => 'Pending farmer allocation',
                'detail' => $item->farmer_name.' · '.((float) $item->allocated_quantity - (float) $item->disbursed_quantity).' MT remaining',
                'tone' => 'warning',
            ])
            ->all();
    }

    private function fulfillmentRate(): float
    {
        $allocated = (float) DB::table('erp_farmer_quotas')->sum('allocated_quantity');

        return $allocated > 0 ? round(((float) DB::table('erp_farmer_quotas')->sum('disbursed_quantity') / $allocated) * 100, 1) : 0;
    }
}
