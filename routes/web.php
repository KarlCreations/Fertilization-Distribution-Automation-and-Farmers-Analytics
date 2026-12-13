<?php

use App\Http\Controllers\CommodityController;
use App\Http\Controllers\DisbursementController;
use App\Http\Controllers\EmployeeAttendanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FarmerQuotaController;
use App\Http\Controllers\FieldActivityController;
use App\Http\Controllers\FinanceDisbursementController;
use App\Http\Controllers\FinanceSettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SalesDashboardController;
use App\Http\Controllers\StockLevelController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SystemAccessController;
use App\Http\Controllers\TradeContractController;
use App\Services\CommodityUnitConverter;
use App\Services\FarmerProfileService;
use App\Services\FinanceDashboardData;
use App\Services\PowerBiService;
use App\Services\WorkspaceDashboardData;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

Route::redirect('/', '/login')->name('home');

use App\Http\Controllers\HrAuthController;
use App\Http\Controllers\HrController;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

Route::get('hr-login', [HrAuthController::class, 'create'])->name('hr-login');

Route::middleware(['auth'])->group(function () {
    Route::get('employee/attendance/check-in', [EmployeeAttendanceController::class, 'create'])->name('employee.attendance.create');
    Route::post('employee/attendance/clock', [EmployeeAttendanceController::class, 'clock'])->name('employee.attendance.clock');
    Route::post('employee/attendance/check-in', [EmployeeAttendanceController::class, 'store'])->name('employee.attendance.store');
    Route::get('employee/attendance/photos/{record}', [EmployeeAttendanceController::class, 'photo'])->name('employee.attendance.photo');
    Route::get('farmer-dashboard', function (Request $request, FarmerProfileService $farmerProfiles, CommodityUnitConverter $unitConverter): Response|RedirectResponse {
        abort_unless($request->user()->role === 'farmer', 403);
        $farmerId = $request->user()->farmer_id;
        abort_unless($farmerId, 403, 'Your account is not linked to a farmer profile.');

        $farmer = DB::table('erp_farmers')->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
            ->where('erp_farmers.id', $farmerId)
            ->first(['erp_farmers.id', 'erp_farmers.full_name', 'erp_farmers.phone', 'erp_farmers.house_address', 'erp_farmers.barangay', 'erp_farmers.municipality', 'erp_farmers.province', 'erp_farmers.region', 'erp_farmers.postal_code', 'erp_farmers.latitude', 'erp_farmers.longitude', 'erp_farmers.zone_id', 'erp_farmers.status', 'erp_farmers.biometric_verified', 'erp_zones.name as zone_name']);
        abort_unless($farmer, 404);

        $municipalityOptions = DB::table('erp_zones')
            ->where('zone_group', 'Davao del Sur Municipality')
            ->orderBy('zone_number')
            ->pluck('name')
            ->all();
        $postalCodesByMunicipality = $farmerProfiles->postalCodesByMunicipality();
        $municipalityOptions = array_values(array_map(
            fn (string $name): array => ['name' => $name, 'postal_code' => $postalCodesByMunicipality[$name] ?? ''],
            array_values(array_filter($municipalityOptions, fn (string $name): bool => isset($postalCodesByMunicipality[$name]))),
        ));
        $missingProfileFields = $farmerProfiles->missingFields($farmer);

        if ($missingProfileFields === []) {
            $assignedZoneId = $farmerProfiles->zoneAtCoordinates((float) $farmer->latitude, (float) $farmer->longitude);

            if ($assignedZoneId !== null && $assignedZoneId !== (int) ($farmer->zone_id ?? 0)) {
                DB::table('erp_farmers')->where('id', $farmerId)->update(['zone_id' => $assignedZoneId, 'updated_at' => now()]);
                $farmer = DB::table('erp_farmers')->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                    ->where('erp_farmers.id', $farmerId)
                    ->first(['erp_farmers.id', 'erp_farmers.full_name', 'erp_farmers.phone', 'erp_farmers.house_address', 'erp_farmers.barangay', 'erp_farmers.municipality', 'erp_farmers.province', 'erp_farmers.region', 'erp_farmers.postal_code', 'erp_farmers.latitude', 'erp_farmers.longitude', 'erp_farmers.zone_id', 'erp_farmers.status', 'erp_farmers.biometric_verified', 'erp_zones.name as zone_name']);
            }

            if ($assignedZoneId === null) {
                $missingProfileFields[] = 'Farm coordinates must be inside a Davao del Sur municipality or Digos City.';
            }
        }

        if ($missingProfileFields !== []) {
            if ($request->query('view') !== 'profile') {
                return to_route('farmer-dashboard', ['view' => 'profile']);
            }

            return Inertia::render('farmer-dashboard', [
                'farmer' => $farmer,
                'quotas' => [],
                'offerings' => [],
                'allocated' => 0,
                'disbursed' => 0,
                'missingProfileFields' => $missingProfileFields,
                'municipalityOptions' => $municipalityOptions,
            ]);
        }

        $allocatedKgSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.allocated_quantity', 'erp_commodities.unit');
        $disbursedKgSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.disbursed_quantity', 'erp_commodities.unit');
        $quotaTotals = DB::table('erp_farmer_quotas')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
            ->where('farmer_id', $farmerId)
            ->selectRaw("COALESCE(SUM({$allocatedKgSql}), 0) as allocated, COALESCE(SUM({$disbursedKgSql}), 0) as disbursed")
            ->first();
        $quotas = DB::table('erp_farmer_quotas')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
            ->join('erp_subsidy_cycles', 'erp_subsidy_cycles.id', '=', 'erp_farmer_quotas.subsidy_cycle_id')->where('farmer_id', $farmerId)->latest('erp_farmer_quotas.id')
            ->get(['erp_farmer_quotas.id', 'erp_commodities.name as commodity_name', 'erp_commodities.unit', 'erp_subsidy_cycles.name as cycle_name', 'allocated_quantity', 'disbursed_quantity', 'erp_farmer_quotas.status']);
        $allocated = (float) ($quotaTotals->allocated ?? 0);
        $disbursed = (float) ($quotaTotals->disbursed ?? 0);
        $businessDate = CarbonImmutable::now('Asia/Manila')->toDateString();
        $offerings = DB::table('erp_subsidy_cycles')
            ->leftJoin('erp_commodities', 'erp_commodities.id', '=', 'erp_subsidy_cycles.commodity_id')
            ->whereIn('erp_subsidy_cycles.status', ['open', 'active'])
            ->where(function ($query) use ($businessDate): void {
                $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', $businessDate);
            })
            ->where(function ($query) use ($businessDate): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $businessDate);
            })
            ->where('erp_subsidy_cycles.available_qty', '>', 0)
            ->whereNotExists(function ($query) use ($farmerId): void {
                $query->select(DB::raw(1))
                    ->from('erp_farmer_quotas')
                    ->whereColumn('erp_farmer_quotas.subsidy_cycle_id', 'erp_subsidy_cycles.id')
                    ->where('erp_farmer_quotas.farmer_id', $farmerId)
                    ->whereNotIn('erp_farmer_quotas.status', ['rejected']);
            })
            ->orderBy('erp_subsidy_cycles.ends_on')
            ->get(['erp_subsidy_cycles.id', 'erp_subsidy_cycles.name', 'erp_subsidy_cycles.status', 'erp_subsidy_cycles.starts_on', 'erp_subsidy_cycles.ends_on', 'erp_subsidy_cycles.available_qty', 'erp_subsidy_cycles.commodity_id', 'erp_commodities.name as commodity_name', 'erp_commodities.unit']);

        return Inertia::render('farmer-dashboard', compact('farmer', 'quotas', 'offerings', 'allocated', 'disbursed', 'municipalityOptions') + ['missingProfileFields' => []]);
    })->middleware('role:farmer')->name('farmer-dashboard');

    Route::patch('farmer-dashboard/profile', function (Request $request, FarmerProfileService $farmerProfiles): RedirectResponse {
        abort_unless($request->user()->role === 'farmer' && $request->user()->farmer_id, 403);
        $municipalityOptions = DB::table('erp_zones')
            ->where('zone_group', 'Davao del Sur Municipality')
            ->pluck('name')
            ->all();
        $postalCodesByMunicipality = $farmerProfiles->postalCodesByMunicipality();
        $municipalityOptions = array_values(array_filter($municipalityOptions, fn (string $name): bool => isset($postalCodesByMunicipality[$name])));
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'house_address' => ['required', 'string', 'max:255'],
            'barangay' => ['required', 'string', 'max:150'],
            'municipality' => ['required', Rule::in($municipalityOptions)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $zoneId = $farmerProfiles->zoneAtCoordinates((float) $validated['latitude'], (float) $validated['longitude']);

        if ($zoneId === null) {
            throw ValidationException::withMessages([
                'latitude' => 'Farm coordinates must be inside a Davao del Sur municipality or Digos City.',
            ]);
        }

        $zoneName = DB::table('erp_zones')->where('id', $zoneId)->value('name');

        if ($validated['municipality'] !== $zoneName) {
            throw ValidationException::withMessages([
                'municipality' => 'Select the municipality or city that contains your farm coordinates.',
            ]);
        }

        DB::transaction(function () use ($request, $validated, $zoneId, $postalCodesByMunicipality): void {
            DB::table('erp_farmers')->where('id', $request->user()->farmer_id)->update([
                ...$validated,
                'province' => 'Davao del Sur',
                'region' => 'Davao Region',
                'postal_code' => $postalCodesByMunicipality[$validated['municipality']],
                'zone_id' => $zoneId,
                'updated_at' => now(),
            ]);
            $request->user()->forceFill(['name' => $validated['full_name']])->save();
        });

        return to_route('farmer-dashboard', ['view' => 'profile'])->with('success', 'Your farmer profile was updated.');
    })->middleware('role:farmer')->name('farmer-profile.update');

    Route::post('farmer-dashboard/offerings/{cycle}/request', function (Request $request, FarmerProfileService $farmerProfiles, int $cycle): RedirectResponse {
        abort_unless($request->user()->role === 'farmer' && $request->user()->farmer_id, 403);
        $farmer = DB::table('erp_farmers')->where('id', $request->user()->farmer_id)->first();
        abort_unless($farmer && $farmerProfiles->missingFields($farmer) === [], 403, 'Complete your profile before requesting an allocation.');
        $validated = $request->validate(['quantity' => ['required', 'numeric', 'min:1']]);
        $offering = DB::table('erp_subsidy_cycles')->where('id', $cycle)->first();
        abort_unless($offering && in_array($offering->status, ['open', 'active'], true), 404, 'Offering is not available.');
        $businessDate = CarbonImmutable::now('Asia/Manila')->toDateString();
        abort_unless(! $offering->starts_on || $businessDate >= $offering->starts_on, 422, 'Offering has not opened yet.');
        abort_unless(! $offering->ends_on || $businessDate <= $offering->ends_on, 422, 'Offering has closed.');
        abort_unless((float) $validated['quantity'] <= (float) $offering->available_qty, 422, 'Requested quantity exceeds the available amount.');
        abort_if(DB::table('erp_farmer_quotas')->where('farmer_id', $request->user()->farmer_id)->where('subsidy_cycle_id', $cycle)->whereNotIn('status', ['rejected'])->exists(), 422, 'You already have a request for this offering.');
        abort_unless($offering->commodity_id, 422, 'This offering is not ready for requests.');

        DB::transaction(function () use ($request, $validated, $offering): void {
            $rejectedQuota = DB::table('erp_farmer_quotas')
                ->where('farmer_id', $request->user()->farmer_id)
                ->where('subsidy_cycle_id', $offering->id)
                ->where('commodity_id', $offering->commodity_id)
                ->where('status', 'rejected')
                ->lockForUpdate()
                ->first(['id']);

            if ($rejectedQuota) {
                $quotaId = $rejectedQuota->id;
                DB::table('erp_farmer_quotas')->where('id', $quotaId)->update([
                    'allocated_quantity' => $validated['quantity'],
                    'disbursed_quantity' => 0,
                    'status' => 'pending',
                ]);
            } else {
                $quotaId = DB::table('erp_farmer_quotas')->insertGetId([
                    'farmer_id' => $request->user()->farmer_id,
                    'subsidy_cycle_id' => $offering->id,
                    'commodity_id' => $offering->commodity_id,
                    'allocated_quantity' => $validated['quantity'],
                    'disbursed_quantity' => 0,
                    'status' => 'pending',
                ]);
            }
            $now = now();
            DB::table('erp_audit_events')->insert([
                'user_id' => $request->user()->id,
                'action' => 'created',
                'module' => 'farmer_offering_request',
                'target_type' => 'erp_farmer_quota',
                'target_id' => (string) $quotaId,
                'payload' => json_encode(['farmer_id' => $request->user()->farmer_id, 'subsidy_cycle_id' => $offering->id, 'quantity' => $validated['quantity']], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return to_route('farmer-dashboard', ['view' => 'offerings'])->with('success', 'Your allocation request was submitted for validation.');
    })->middleware('role:farmer')->name('farmer-offerings.request');
    Route::post('notifications/{event}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('event')
        ->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
    Route::post('farmers/{farmer}/profile-reminder', [NotificationController::class, 'remindFarmer'])
        ->whereNumber('farmer')
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmers.profile-reminder');

    Route::get('power-bi/embed-config', function (PowerBiService $powerBi): JsonResponse {
        try {
            return response()->json($powerBi->embedConfiguration());
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    })->middleware('role:executive,admin,operations_director,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,hr,hr_employee,subsidy,subsidy_staff,field_operations,field_operations_staff')->name('power-bi.embed-config');

    Route::get('dashboard', function (CommodityUnitConverter $unitConverter) {
        $stockKilogramsSql = $unitConverter->toKilogramsSql('erp_stock_levels.on_hand_quantity', 'erp_commodities.unit');
        $allocatedKilogramsSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.allocated_quantity', 'erp_commodities.unit');
        $disbursedKilogramsSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.disbursed_quantity', 'erp_commodities.unit');

        return Inertia::render('dashboard', [
            'overviewMetrics' => [
                'registeredFarmers' => DB::table('erp_farmers')->count(),
                'inventoryOnHand' => DB::table('erp_stock_levels')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')->sum(DB::raw($stockKilogramsSql)),
                'distributionActivity' => DB::table('erp_farmer_quotas')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')->sum(DB::raw($disbursedKilogramsSql)),
                'tradeValue' => DB::table('erp_trade_contracts')->selectRaw('COALESCE(SUM(volume_quantity * price_per_unit), 0) AS total')->value('total'),
            ],
            'quotaLedger' => DB::table('erp_farmer_quotas')
                ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->join('erp_subsidy_cycles', 'erp_subsidy_cycles.id', '=', 'erp_farmer_quotas.subsidy_cycle_id')
                ->orderByDesc('erp_farmer_quotas.id')
                ->limit(8)
                ->get([
                    'erp_farmer_quotas.id',
                    'erp_farmers.full_name as farmer_name',
                    'erp_commodities.name as commodity_name',
                    'erp_commodities.unit',
                    'erp_subsidy_cycles.name as cycle_name',
                    'erp_farmer_quotas.allocated_quantity',
                    'erp_farmer_quotas.disbursed_quantity',
                    'erp_farmer_quotas.status',
                ]),
            'inventorySummary' => DB::table('erp_stock_levels')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                ->groupBy('erp_commodities.id', 'erp_commodities.name')
                ->selectRaw('erp_commodities.name as name, erp_commodities.unit, SUM(erp_stock_levels.on_hand_quantity) as on_hand_quantity, SUM(erp_stock_levels.capacity_quantity) as capacity_quantity, MIN(erp_stock_levels.runway_days) as runway_days')
                ->orderByDesc('on_hand_quantity')
                ->limit(3)
                ->get(),
            'zoneFulfillment' => DB::table('erp_farmer_quotas')
                ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                ->groupBy('erp_zones.id', 'erp_zones.name')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->selectRaw("COALESCE(erp_zones.name, 'Unassigned') as zone_name, SUM({$allocatedKilogramsSql}) as allocated_quantity, SUM({$disbursedKilogramsSql}) as disbursed_quantity")
                ->orderByDesc('allocated_quantity')
                ->limit(6)
                ->get(),
            'operationsAlerts' => DB::table('erp_stock_levels')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                ->join('erp_depots', 'erp_depots.id', '=', 'erp_stock_levels.depot_id')
                ->whereIn('erp_stock_levels.status', ['out_of_stock', 'reorder_due'])
                ->orderByRaw("CASE erp_stock_levels.status WHEN 'out_of_stock' THEN 0 ELSE 1 END")
                ->limit(5)
                ->get([
                    'erp_commodities.name as commodity_name',
                    'erp_depots.name as depot_name',
                    'erp_stock_levels.status',
                ])
                ->map(fn (object $item): array => [
                    'title' => $item->status === 'out_of_stock' ? 'Stockout risk' : 'Reorder required',
                    'detail' => $item->commodity_name.' at '.$item->depot_name,
                    'tone' => $item->status === 'out_of_stock' ? 'critical' : 'warning',
                ])
                ->merge(
                    DB::table('erp_farmer_quotas')
                        ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                        ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                        ->whereColumn('erp_farmer_quotas.disbursed_quantity', '<', 'erp_farmer_quotas.allocated_quantity')
                        ->orderByDesc(DB::raw('erp_farmer_quotas.allocated_quantity - erp_farmer_quotas.disbursed_quantity'))
                        ->limit(3)
                        ->get()
                        ->map(fn (object $item): array => [
                            'title' => 'Pending farmer allocation',
                            'detail' => $item->full_name.' has '.number_format((float) $item->allocated_quantity - (float) $item->disbursed_quantity, 2).' '.$item->unit.' remaining',
                            'tone' => 'warning',
                        ]),
                )
                ->values()
                ->all(),
            'operationsAvailability' => [
                ['label' => 'Active workforce', 'value' => DB::table('erp_employees')->where('is_active', true)->count(), 'detail' => 'Employees available for assignment'],
                ['label' => 'Field assignments', 'value' => DB::table('erp_employees')->whereNotNull('zone_id')->where('is_active', true)->count(), 'detail' => 'Active staff assigned to zones'],
                ['label' => 'Pending verification', 'value' => DB::table('erp_farmers')->where('status', 'pending_verification')->count(), 'detail' => 'Farmers awaiting review'],
            ],
        ]);
    })->middleware('role:executive,manager,admin,operations_director')->name('dashboard');

    Route::get('data-analytics', function (CommodityUnitConverter $unitConverter) {
        $salesKilogramsSql = $unitConverter->toKilogramsSql('erp_sales.quantity', 'erp_commodities.unit');
        $monthlySales = DB::table('erp_sales')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_sales.commodity_id')
            ->selectRaw("strftime('%Y-%m', erp_sales.sale_date) as period, SUM(erp_sales.total_amount) as revenue, SUM({$salesKilogramsSql}) as volume, COUNT(*) as transactions")
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(fn (object $row): array => [
                'period' => $row->period,
                'revenue' => (float) $row->revenue,
                'volume' => (float) $row->volume,
                'transactions' => (int) $row->transactions,
            ])
            ->values()
            ->all();

        $forecastHistory = array_slice($monthlySales, -24);
        $forecast = [];
        $forecastSummary = [
            'method' => '24-month linear trend with seasonal baseline',
            'horizon' => 3,
            'confidence' => 'insufficient data',
            'nextRevenue' => null,
            'nextVolume' => null,
            'trendPercent' => null,
        ];
        if (count($forecastHistory) >= 6) {
            $xValues = range(0, count($forecastHistory) - 1);
            $xAverage = array_sum($xValues) / count($xValues);
            $revenueAverage = array_sum(array_column($forecastHistory, 'revenue')) / count($forecastHistory);
            $volumeAverage = array_sum(array_column($forecastHistory, 'volume')) / count($forecastHistory);
            $variance = array_sum(array_map(fn (int $x): float => ($x - $xAverage) ** 2, $xValues));
            $revenueSlope = $variance > 0 ? array_sum(array_map(
                fn (int $x, array $sale): float => ($x - $xAverage) * ($sale['revenue'] - $revenueAverage),
                $xValues,
                $forecastHistory,
            )) / $variance : 0;
            $volumeSlope = $variance > 0 ? array_sum(array_map(
                fn (int $x, array $sale): float => ($x - $xAverage) * ($sale['volume'] - $volumeAverage),
                $xValues,
                $forecastHistory,
            )) / $variance : 0;
            $revenueIntercept = $revenueAverage - ($revenueSlope * $xAverage);
            $volumeIntercept = $volumeAverage - ($volumeSlope * $xAverage);
            $lastPeriod = CarbonImmutable::createFromFormat('Y-m', $forecastHistory[array_key_last($forecastHistory)]['period']);

            for ($step = 1; $step <= 3; $step++) {
                $forecastPeriod = $lastPeriod->addMonths($step);
                $forecastX = count($forecastHistory) - 1 + $step;
                $forecast[] = [
                    'period' => $forecastPeriod->format('Y-m'),
                    'revenue' => round(max(0, $revenueIntercept + ($revenueSlope * $forecastX)), 2),
                    'volume' => round(max(0, $volumeIntercept + ($volumeSlope * $forecastX)), 2),
                ];
            }

            $firstRevenue = (float) $forecastHistory[0]['revenue'];
            $lastRevenue = (float) $forecastHistory[array_key_last($forecastHistory)]['revenue'];
            $trendPercent = $firstRevenue > 0 ? (($lastRevenue - $firstRevenue) / $firstRevenue) * 100 : 0;
            $confidence = count($forecastHistory) >= 18 ? 'moderate' : 'low';
            $forecastSummary = [
                'method' => '24-month linear trend with seasonal baseline',
                'horizon' => 3,
                'confidence' => $confidence,
                'nextRevenue' => $forecast[0]['revenue'] ?? null,
                'nextVolume' => $forecast[0]['volume'] ?? null,
                'trendPercent' => round($trendPercent, 1),
            ];
        }

        $stockKilogramsSql = $unitConverter->toKilogramsSql('erp_stock_levels.on_hand_quantity', 'erp_commodities.unit');
        $stock = DB::table('erp_stock_levels')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN erp_stock_levels.status = ? THEN 1 ELSE 0 END) as alerts, SUM({$stockKilogramsSql}) as on_hand", ['out_of_stock'])
            ->first();

        $averageDailyVolume = (float) DB::table('erp_sales')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_sales.commodity_id')
            ->whereDate('erp_sales.sale_date', '>=', now()->subDays(30))
            ->selectRaw("COALESCE(SUM({$salesKilogramsSql}), 0) / 30.0 as average_daily_quantity")
            ->value('average_daily_quantity');
        $allocatedKilogramsSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.allocated_quantity', 'erp_commodities.unit');
        $disbursedKilogramsSql = $unitConverter->toKilogramsSql('erp_farmer_quotas.disbursed_quantity', 'erp_commodities.unit');
        $quotaTotals = DB::table('erp_farmer_quotas')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
            ->selectRaw("COALESCE(SUM({$allocatedKilogramsSql}), 0) as allocated, COALESCE(SUM({$disbursedKilogramsSql}), 0) as disbursed")
            ->first();
        $paymentRisk = DB::table('erp_sales')->selectRaw("COUNT(*) as total, SUM(CASE WHEN payment_status != 'paid' THEN 1 ELSE 0 END) as unpaid, COALESCE(SUM(total_amount - paid_amount), 0) as outstanding")->first();
        $attendanceRisk = DB::table('erp_attendance_records')->selectRaw("COUNT(*) as total, SUM(CASE WHEN status IN ('absent', 'late') THEN 1 ELSE 0 END) as exceptions")->first();
        $pendingActivities = DB::table('erp_field_activities')->whereIn('status', ['pending', 'scheduled'])->count();
        $utilization = (float) ($quotaTotals->allocated ?? 0) > 0 ? ((float) $quotaTotals->disbursed / (float) $quotaTotals->allocated) * 100 : 0;
        $recommendations = [];
        if ((int) ($stock->alerts ?? 0) > 0) {
            $recommendations[] = ['title' => 'Review stock alerts', 'action' => 'Replenish items at or below their configured threshold.', 'reason' => $stock->alerts.' stock records need attention.', 'impact' => 'Reduce stockout risk', 'owner' => 'Inventory'];
        }
        if ($averageDailyVolume > 0 && ((float) ($stock->on_hand ?? 0) / $averageDailyVolume) < 14) {
            $recommendations[] = ['title' => 'Prioritize replenishment', 'action' => 'Create a replenishment request for the fastest-moving stock.', 'reason' => 'Projected coverage is below 14 days.', 'impact' => 'Protect near-term sales and distribution', 'owner' => 'Inventory'];
        }
        if ((int) ($paymentRisk->unpaid ?? 0) > 0) {
            $recommendations[] = ['title' => 'Prioritize payment follow-up', 'action' => 'Contact customers with outstanding balances, starting with the largest exposure.', 'reason' => $paymentRisk->unpaid.' unpaid transactions remain.', 'impact' => 'Improve cash collection', 'owner' => 'Finance'];
        }
        if ((int) ($attendanceRisk->exceptions ?? 0) > 0 || $pendingActivities > 0) {
            $recommendations[] = ['title' => 'Resolve workforce exceptions', 'action' => 'Review attendance exceptions and reassign overdue field activities.', 'reason' => $attendanceRisk->exceptions.' attendance exceptions and '.$pendingActivities.' pending activities require review.', 'impact' => 'Improve field completion', 'owner' => 'HR / Field Operations'];
        }
        if ($utilization < 60 && (float) ($quotaTotals->allocated ?? 0) > 0) {
            $recommendations[] = ['title' => 'Accelerate subsidy fulfillment', 'action' => 'Prioritize verified farmers with remaining allocations.', 'reason' => 'Only '.round($utilization, 1).'% of allocated quantity is disbursed.', 'impact' => 'Increase subsidy utilization', 'owner' => 'Subsidy'];
        }
        if ($recommendations === []) {
            $recommendations[] = ['title' => 'Maintain current operating plan', 'action' => 'Continue monitoring the dashboards after the next data refresh.', 'reason' => 'No high-priority exception was detected.', 'impact' => 'Sustain stable operations', 'owner' => 'Managers'];
        }

        return Inertia::render('data-analytics', [
            'monthlySales' => $monthlySales,
            'forecast' => $forecast,
            'forecastSummary' => $forecastSummary,
            'stockSummary' => [
                'total' => (int) ($stock->total ?? 0),
                'alerts' => (int) ($stock->alerts ?? 0),
                'onHand' => (float) ($stock->on_hand ?? 0),
                'averageDailyVolume' => $averageDailyVolume,
                'estimatedDaysRemaining' => $averageDailyVolume > 0 ? round(((float) ($stock->on_hand ?? 0)) / $averageDailyVolume) : null,
            ],
            'subsidySummary' => ['allocated' => (float) ($quotaTotals->allocated ?? 0), 'disbursed' => (float) ($quotaTotals->disbursed ?? 0)],
            'paymentSummary' => ['total' => (int) ($paymentRisk->total ?? 0), 'unpaid' => (int) ($paymentRisk->unpaid ?? 0), 'outstanding' => (float) ($paymentRisk->outstanding ?? 0)],
            'workforceSummary' => ['attendanceRecords' => (int) ($attendanceRisk->total ?? 0), 'exceptions' => (int) ($attendanceRisk->exceptions ?? 0), 'pendingActivities' => $pendingActivities],
            'recommendations' => $recommendations,
            'counts' => [
                'farmers' => DB::table('erp_farmers')->count(),
                'employees' => DB::table('erp_employees')->count(),
                'sales' => DB::table('erp_sales')->count(),
            ],
        ]);
    })->middleware('role:executive,manager')->name('data-analytics');

    Route::get('farmer-management-dashboard', function (WorkspaceDashboardData $dashboardData, FarmerProfileService $farmerProfiles) {
        $data = $dashboardData->forRole('subsidy');
        $data['dashboardData']['productTypes'] = DB::table('erp_commodities')
            ->where('category', 'fertilizer')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'grade', 'unit'])
            ->map(fn (object $commodity): array => [
                'id' => (int) $commodity->id,
                'name' => $commodity->name,
                'category' => $commodity->category,
                'grade' => $commodity->grade,
                'unit' => $commodity->unit,
            ])
            ->all();
        $data['newRegisteredFarmers'] = DB::table('erp_farmers')
            ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
            ->latest('erp_farmers.id')
            ->limit(100)
            ->get(['erp_farmers.id', 'erp_farmers.full_name', 'erp_farmers.phone', 'erp_farmers.house_address', 'erp_farmers.barangay', 'erp_farmers.municipality', 'erp_farmers.province', 'erp_farmers.region', 'erp_farmers.postal_code', 'erp_farmers.latitude', 'erp_farmers.longitude', 'erp_farmers.zone_id', 'erp_farmers.status', 'erp_farmers.created_at', 'erp_zones.name as zone_name'])
            ->map(function (object $farmer) use ($farmerProfiles): array {
                $missingFields = $farmerProfiles->missingFields($farmer);

                return [
                    'id' => $farmer->id,
                    'full_name' => $farmer->full_name,
                    'phone' => $farmer->phone,
                    'created_at' => $farmer->created_at,
                    'zone_name' => $farmer->zone_name,
                    'profile_complete' => $missingFields === [],
                    'missing_fields' => $missingFields,
                    'status' => $farmer->status,
                ];
            })
            ->filter(fn (array $farmer): bool => ! $farmer['profile_complete'] || $farmer['status'] === 'pending_verification')
            ->take(12)
            ->map(fn (array $farmer): array => collect($farmer)->except('status')->all())
            ->values()
            ->all();

        return Inertia::render('role-dashboard', ['role' => 'subsidy', ...$data]);

        /*
        return Inertia::render('subsidy-dashboard', [
            'subsidyMetrics' => [
                'registeredFarmers' => DB::table('erp_farmers')->count(),
                'pendingVerification' => DB::table('erp_farmers')->where('status', 'pending_verification')->count(),
                'verifiedFarmers' => DB::table('erp_farmers')->where('biometric_verified', true)->count(),
                'totalAllocated' => DB::table('erp_farmer_quotas')->sum('allocated_quantity'),
                'totalDisbursed' => DB::table('erp_farmer_quotas')->sum('disbursed_quantity'),
                'activeCycles' => DB::table('erp_subsidy_cycles')->whereIn('status', ['active', 'open'])->count(),
            ],
            'quotaLedger' => DB::table('erp_farmer_quotas')
                ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->join('erp_subsidy_cycles', 'erp_subsidy_cycles.id', '=', 'erp_farmer_quotas.subsidy_cycle_id')
                ->latest('erp_farmer_quotas.id')
                ->limit(8)
                ->get([
                    'erp_farmer_quotas.id',
                    'erp_farmers.full_name as farmer_name',
                    'erp_commodities.name as commodity_name',
                    'erp_subsidy_cycles.name as cycle_name',
                    'erp_farmer_quotas.allocated_quantity',
                    'erp_farmer_quotas.disbursed_quantity',
                    'erp_commodities.unit',
                ]),
            'zoneSummary' => DB::table('erp_farmers')
                ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                ->groupBy('erp_zones.id', 'erp_zones.name')
                ->orderByDesc('farmer_count')
                ->limit(8)
                ->get([
                    DB::raw("COALESCE(erp_zones.name, 'Unassigned') as zone_name"),
                    DB::raw('COUNT(erp_farmers.id) as farmer_count'),
                ]),
            'verificationQueue' => DB::table('erp_farmers')
                ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                ->where('erp_farmers.status', 'pending_verification')
                ->latest('erp_farmers.id')
                ->limit(8)
                ->get([
                    'erp_farmers.id',
                    'erp_farmers.full_name',
                    'erp_farmers.national_id',
                    'erp_farmers.created_at',
                    'erp_farmers.status',
                    'erp_zones.name as zone_name',
                ]),
        ]);
        */
    })->middleware('role:manager,subsidy,subsidy_staff')->name('farmer-management-dashboard');

    Route::get('field-operations-dashboard', function (WorkspaceDashboardData $dashboardData) {
        $data = $dashboardData->forRole('field_operations');

        return Inertia::render('role-dashboard', ['role' => 'field_operations', ...$data]);
    })->middleware('role:field_operations,field_operations_staff')->name('field-operations-dashboard');

    Route::get('employee-settings', [HrController::class, 'employeeSettings'])
        ->middleware('role:executive,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,hr,hr_employee,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings');

    Route::get('employee-settings/profile', [HrController::class, 'profile'])
        ->middleware('role:executive,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings.profile');
    Route::patch('employee-settings/profile', [HrController::class, 'updateProfile'])
        ->middleware('role:executive,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings.profile.update');
    Route::put('employee-settings/password', [HrController::class, 'updatePassword'])
        ->middleware('role:executive,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings.password');
    Route::post('employee-settings/notifications', [HrController::class, 'updateNotificationPreferences'])
        ->middleware('role:executive,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings.notifications');
    Route::patch('finance-settings', [FinanceSettingsController::class, 'update'])
        ->middleware('role:finance,finance_staff')
        ->name('finance-settings.update');
    Route::post('finance-settings/avatar', [FinanceSettingsController::class, 'updateAvatar'])
        ->middleware('role:finance,finance_staff')
        ->name('finance-settings.avatar');
    Route::patch('hr-profile', [HrController::class, 'updateProfile'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-profile.update');
    Route::put('hr-profile/password', [HrController::class, 'updatePassword'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-profile.password');
    Route::post('hr-profile/photo', [HrController::class, 'updateProfilePhoto'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-profile.photo');
    Route::delete('hr-profile/photo', [HrController::class, 'deleteProfilePhoto'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-profile.photo.destroy');
    Route::post('employee-settings/photo', [HrController::class, 'updateProfilePhoto'])
        ->middleware('role:inventory,inventory_staff,sales,sales_staff,finance,finance_staff,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings.photo');
    Route::delete('employee-settings/photo', [HrController::class, 'deleteProfilePhoto'])
        ->middleware('role:inventory,inventory_staff,sales,sales_staff,finance,finance_staff,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-settings.photo.destroy');

    Route::post('hr/settings', [HrController::class, 'updateSettings'])
        ->middleware('role:manager,admin,operations_director,hr,hr_employee')
        ->name('hr.settings.update');

    Route::get('hr-attendance-leave', [HrController::class, 'attendanceLeave'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-attendance-leave');

    Route::get('hr-profile', [HrController::class, 'profile'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-profile');

    Route::get('hr-settings', [HrController::class, 'hrSettings'])
        ->middleware('role:executive,inventory,inventory_staff,sales,sales_staff,finance,finance_staff,hr,hr_employee,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('hr-settings');

    Route::get('employee-requests', fn () => Inertia::render('employee-requests'))
        ->middleware('role:inventory,inventory_staff,sales,sales_staff,finance,finance_staff,hr,hr_employee,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-requests');

    Route::post('hr/attendance', [HrController::class, 'storeDailyAttendance'])
        ->middleware('role:hr,hr_employee')
        ->name('hr.attendance.store');

    Route::post('hr/attendance/auto-record', [HrController::class, 'autoRecordAttendance'])
        ->middleware('role:hr,hr_employee')
        ->name('hr.attendance.auto-record');

    Route::post('hr/attendance/clock', [HrController::class, 'clockEmployee'])
        ->middleware('role:hr,hr_employee')
        ->name('hr.attendance.clock');

    Route::post('hr/leave-requests/{id}/review', [HrController::class, 'reviewLeaveRequest'])
        ->middleware('role:hr,hr_employee')
        ->name('hr.leave-requests.review');

    Route::post('employee-requests', [HrController::class, 'submitEmployeeRequest'])
        ->middleware('role:inventory,inventory_staff,sales,sales_staff,finance,finance_staff,hr,hr_employee,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('employee-requests.store');

    Route::post('hr/settings/notifications', [HrController::class, 'updateNotificationPreferences'])
        ->middleware('role:hr,hr_employee')
        ->name('hr.settings.notifications');

    Route::get('inventory-dashboard', function (WorkspaceDashboardData $dashboardData) {
        $data = $dashboardData->forRole('inventory');

        return Inertia::render('role-dashboard', ['role' => 'inventory', ...$data]);
    })->middleware('role:inventory,inventory_staff')->name('inventory-dashboard');

    Route::middleware('role:executive,manager,admin,operations_director,sales,sales_staff')->group(function (): void {
        Route::get('sales-dashboard', [SalesDashboardController::class, 'index'])->name('sales-dashboard');
        Route::get('sales-dashboard/export/csv', [SalesDashboardController::class, 'exportCsv'])->name('sales-dashboard.export.csv');
    });

    Route::middleware('role:manager,admin,operations_director,sales,sales_staff')->group(function (): void {
        Route::post('sales', [SalesDashboardController::class, 'store'])->name('sales.store');
        Route::put('sales/{sale}', [SalesDashboardController::class, 'update'])->name('sales.update');
        Route::delete('sales/{sale}', [SalesDashboardController::class, 'destroy'])->name('sales.destroy');
        Route::post('sales/{sale}/restore', [SalesDashboardController::class, 'restore'])->name('sales.restore');
    });

    Route::get('finance-dashboard', function (FinanceDashboardData $financeData) {
        return Inertia::render('role-dashboard', [
            'role' => 'finance',
            'financeData' => $financeData->snapshot(),
        ]);
    })->middleware('role:executive,manager,admin,operations_director,finance,finance_staff')->name('finance-dashboard');

    Route::get('hr-dashboard', [HrController::class, 'dashboard'])
        ->middleware('role:hr,hr_employee')
        ->name('hr-dashboard');

    Route::get('farmer-registry', function (CommodityUnitConverter $unitConverter) {
        $zoneNumberColumn = Schema::hasColumn('erp_zones', 'zone_number') ? 'zone_number' : 'zone_no';
        $cycleIdColumn = Schema::hasColumn('erp_farmer_quotas', 'subsidy_cycle_id') ? 'subsidy_cycle_id' : 'cycle_id';
        $allocatedQuantityColumn = Schema::hasColumn('erp_farmer_quotas', 'allocated_quantity') ? 'allocated_quantity' : 'allocated_qty';
        $disbursedQuantityColumn = Schema::hasColumn('erp_farmer_quotas', 'disbursed_quantity') ? 'disbursed_quantity' : 'disbursed_qty';
        $quotaStatusColumn = Schema::hasColumn('erp_farmer_quotas', 'status')
            ? 'erp_farmer_quotas.status'
            : DB::raw("'approved' as status");
        $commoditiesQuery = DB::table('erp_commodities')->orderBy('name');

        if (Schema::hasColumn('erp_commodities', 'is_active')) {
            $commoditiesQuery->where('is_active', true);
        }

        $allocatedKilogramsSql = $unitConverter->toKilogramsSql("erp_farmer_quotas.{$allocatedQuantityColumn}", 'erp_commodities.unit');
        $disbursedKilogramsSql = $unitConverter->toKilogramsSql("erp_farmer_quotas.{$disbursedQuantityColumn}", 'erp_commodities.unit');

        return Inertia::render('farmer-registry', [
            'farmers' => DB::table('erp_farmers')
                ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
                ->orderBy('erp_farmers.full_name')
                ->limit(200)
                ->get([
                    'erp_farmers.id',
                    'erp_farmers.national_id',
                    'erp_farmers.full_name',
                    'erp_farmers.phone',
                    'erp_farmers.zone_id',
                    'erp_farmers.status',
                    'erp_farmers.biometric_verified',
                    'erp_zones.name as zone_name',
                ]),
            'zones' => DB::table('erp_zones')->where('zone_group', 'Davao del Sur Municipality')->orderBy('zone_number')->get(['id', 'name']),
            'quotaFarmers' => DB::table('erp_farmers')->orderBy('full_name')->get(['id', 'full_name', 'national_id']),
            'quotaCommodities' => $commoditiesQuery->get(['id', 'name', 'category', 'grade', 'unit']),
            'subsidyCycles' => DB::table('erp_subsidy_cycles')->orderByDesc('id')->get(['id', 'name']),
            'registryMetrics' => [
                'registeredFarmers' => DB::table('erp_farmers')->count(),
                'quotaDisbursed' => DB::table('erp_farmer_quotas')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')->sum(DB::raw($disbursedKilogramsSql)),
                'activeQuotaRecords' => DB::table('erp_farmer_quotas')->count(),
                'quotaAllocated' => DB::table('erp_farmer_quotas')->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')->sum(DB::raw($allocatedKilogramsSql)),
            ],
            'quotaLedger' => DB::table('erp_farmer_quotas')
                ->join('erp_farmers', 'erp_farmers.id', '=', 'erp_farmer_quotas.farmer_id')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->join('erp_subsidy_cycles', 'erp_subsidy_cycles.id', '=', 'erp_farmer_quotas.'.$cycleIdColumn)
                ->orderByDesc('erp_farmer_quotas.id')
                ->limit(200)
                ->get([
                    'erp_farmer_quotas.id',
                    'erp_farmer_quotas.farmer_id',
                    'erp_farmer_quotas.'.$cycleIdColumn.' as subsidy_cycle_id',
                    'erp_farmer_quotas.commodity_id',
                    'erp_farmers.full_name as farmer_name',
                    'erp_farmers.national_id',
                    'erp_commodities.name as commodity_name',
                    'erp_commodities.unit',
                    'erp_subsidy_cycles.name as cycle_name',
                    'erp_farmer_quotas.'.$allocatedQuantityColumn.' as allocated_quantity',
                    'erp_farmer_quotas.'.$disbursedQuantityColumn.' as disbursed_quantity',
                    $quotaStatusColumn,
                ]),
        ]);
    })->middleware('role:executive,manager,admin,operations_director,subsidy,subsidy_staff')->name('farmer-registry');

    Route::get('subsidy-allocations', function () {
        $hasOfferingCommodity = Schema::hasColumn('erp_subsidy_cycles', 'commodity_id');
        $hasAvailableQuantity = Schema::hasColumn('erp_subsidy_cycles', 'available_qty');
        $allocationsQuery = DB::table('erp_subsidy_cycles')->orderByDesc('erp_subsidy_cycles.id')->limit(200);
        $allocationColumns = [
            'erp_subsidy_cycles.id',
            'erp_subsidy_cycles.name',
            $hasOfferingCommodity ? 'erp_subsidy_cycles.commodity_id' : DB::raw('NULL as commodity_id'),
            'erp_subsidy_cycles.fiscal_period',
            'erp_subsidy_cycles.starts_on',
            'erp_subsidy_cycles.ends_on',
            'erp_subsidy_cycles.status',
            $hasAvailableQuantity ? 'erp_subsidy_cycles.available_qty' : DB::raw('NULL as available_qty'),
            $hasOfferingCommodity ? 'erp_commodities.name as commodity_name' : DB::raw('NULL as commodity_name'),
            $hasOfferingCommodity ? 'erp_commodities.unit' : DB::raw("'units' as unit"),
        ];
        $commoditiesQuery = DB::table('erp_commodities');

        if ($hasOfferingCommodity) {
            $allocationsQuery->leftJoin('erp_commodities', 'erp_commodities.id', '=', 'erp_subsidy_cycles.commodity_id');
        }

        if (Schema::hasColumn('erp_commodities', 'is_active')) {
            $commoditiesQuery->where('is_active', true);
        }

        return Inertia::render('subsidy-allocations', [
            'allocations' => $allocationsQuery->get($allocationColumns),
            'commodities' => $commoditiesQuery->orderBy('name')->get(['id', 'name', 'category', 'grade', 'unit']),
            'cycles' => DB::table('erp_subsidy_cycles')->orderByDesc('id')->get(['id', 'name', 'status']),
        ]);
    })->middleware('role:manager,subsidy,subsidy_staff')->name('subsidy-allocations');

    Route::post('subsidy-allocations', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fiscal_period' => ['nullable', 'string', 'max:100'],
            'commodity_id' => [
                'required',
                'integer',
                Rule::exists('erp_commodities', 'id')->where(function ($query): void {
                    if (Schema::hasColumn('erp_commodities', 'is_active')) {
                        $query->where('is_active', true);
                    }
                }),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'available_qty' => ['required', 'numeric', 'min:0.01'],
            'status' => ['required', Rule::in(['planned', 'open', 'active', 'closed'])],
        ]);

        DB::table('erp_subsidy_cycles')->insert($validated);

        return redirect()
            ->route('subsidy-allocations')
            ->with('success', 'Subsidy offering opened successfully.');
    })->middleware('role:manager,subsidy,subsidy_staff')->name('subsidy-allocations.store');

    Route::put('subsidy-allocations/{id}', function (Request $request, int $id) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fiscal_period' => ['nullable', 'string', 'max:100'],
            'commodity_id' => [
                'required',
                'integer',
                Rule::exists('erp_commodities', 'id')->where(function ($query): void {
                    if (Schema::hasColumn('erp_commodities', 'is_active')) {
                        $query->where('is_active', true);
                    }
                }),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'available_qty' => ['required', 'numeric', 'min:0.01'],
            'status' => ['required', Rule::in(['planned', 'open', 'active', 'closed'])],
        ]);

        abort_if(! DB::table('erp_subsidy_cycles')->where('id', $id)->exists(), 404, 'Subsidy offering not found.');

        DB::table('erp_subsidy_cycles')
            ->where('id', $id)
            ->update($validated);

        return redirect()
            ->route('subsidy-allocations')
            ->with('success', 'Subsidy offering updated successfully.');
    })->middleware('role:manager,subsidy,subsidy_staff')->name('subsidy-allocations.update');

    Route::delete('subsidy-allocations/{id}', function (int $id) {
        $cycleIdColumn = Schema::hasColumn('erp_farmer_quotas', 'subsidy_cycle_id') ? 'subsidy_cycle_id' : 'cycle_id';

        abort_if(! DB::table('erp_subsidy_cycles')->where('id', $id)->exists(), 404, 'Subsidy offering not found.');

        if (DB::table('erp_farmer_quotas')->where($cycleIdColumn, $id)->exists()) {
            return redirect()
                ->route('subsidy-allocations')
                ->withErrors([
                    'allocation' => 'This offering cannot be deleted because farmer requests already exist.',
                ]);
        }

        DB::table('erp_subsidy_cycles')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('subsidy-allocations')
            ->with('success', 'Subsidy offering deleted successfully.');
    })->middleware('role:manager,subsidy,subsidy_staff')->name('subsidy-allocations.destroy');

    // disbursement records
    Route::get('disbursement-records', function () {
        $cycleIdColumn = Schema::hasColumn('erp_farmer_quotas', 'subsidy_cycle_id') ? 'subsidy_cycle_id' : 'cycle_id';
        $allocatedQuantityColumn = Schema::hasColumn('erp_farmer_quotas', 'allocated_quantity') ? 'allocated_quantity' : 'allocated_qty';
        $disbursedQuantityColumn = Schema::hasColumn('erp_farmer_quotas', 'disbursed_quantity') ? 'disbursed_quantity' : 'disbursed_qty';

        return Inertia::render('disbursement-records', [
            'allocations' => DB::table('erp_farmer_quotas')
                ->join(
                    'erp_farmers',
                    'erp_farmers.id',
                    '=',
                    'erp_farmer_quotas.farmer_id'
                )
                ->join(
                    'erp_commodities',
                    'erp_commodities.id',
                    '=',
                    'erp_farmer_quotas.commodity_id'
                )
                ->join(
                    'erp_subsidy_cycles',
                    'erp_subsidy_cycles.id',
                    '=',
                    'erp_farmer_quotas.'.$cycleIdColumn
                )
                ->orderByDesc('erp_farmer_quotas.id')
                ->limit(200)
                ->get([
                    'erp_farmer_quotas.id',
                    'erp_farmer_quotas.farmer_id',
                    'erp_farmer_quotas.'.$cycleIdColumn.' as subsidy_cycle_id',
                    'erp_farmer_quotas.commodity_id',
                    'erp_farmers.full_name as farmer_name',
                    'erp_farmers.national_id',
                    'erp_commodities.name as commodity_name',
                    'erp_commodities.unit as commodity_unit',
                    'erp_subsidy_cycles.name as cycle_name',
                    'erp_farmer_quotas.'.$allocatedQuantityColumn.' as allocated_quantity',
                    'erp_farmer_quotas.'.$disbursedQuantityColumn.' as disbursed_quantity',
                ]),
        ]);
    })->middleware('role:manager,subsidy,subsidy_staff')->name('disbursement-records');

    Route::post(
        '/disbursement-records/{id}/record',
        [DisbursementController::class, 'record']
    )->middleware('role:manager,subsidy,subsidy_staff')
        ->name('disbursement-records.record');

    Route::get(
        '/disbursement-records/{id}/history',
        [DisbursementController::class, 'history']
    )->middleware('role:manager,subsidy,subsidy_staff')
        ->name('disbursement-records.history');

    Route::post('farmer-registry', function (Request $request) {
        $validated = $request->validate([
            'national_id' => ['required', 'string', 'max:255', 'unique:erp_farmers,national_id'],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'zone_id' => ['nullable', 'integer', 'exists:erp_zones,id'],
        ]);

        DB::table('erp_farmers')->insert([
            'national_id' => $validated['national_id'],
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'] ?? null,
            'zone_id' => $validated['zone_id'] ?? null,
            'status' => 'pending_verification',
            'biometric_verified' => false,
            'registered_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('farmer-registry')
            ->with('success', 'Farmer registered successfully.');
    })->middleware('role:manager,subsidy,subsidy_staff')->name('farmer-registry.store');

    Route::get('field-activities', [FieldActivityController::class, 'index'])
        ->middleware('role:manager,subsidy,subsidy_staff,field_operations,field_operations_staff')
        ->name('field-activities.index');
    Route::post('field-activities', [FieldActivityController::class, 'store'])
        ->middleware('role:manager,subsidy,subsidy_staff,field_operations')
        ->name('field-activities.store');
    Route::patch('field-activities/{activity}', [FieldActivityController::class, 'update'])
        ->whereNumber('activity')
        ->middleware('role:field_operations_staff')
        ->name('field-activities.update');
    Route::post('field-activities/{activity}/edit-request', [FieldActivityController::class, 'requestEdit'])
        ->whereNumber('activity')
        ->middleware('role:field_operations_staff')
        ->name('field-activities.edit-request');
    Route::patch('field-activity-edit-requests/{editRequest}', [FieldActivityController::class, 'reviewEditRequest'])
        ->whereNumber('editRequest')
        ->middleware('role:subsidy,subsidy_staff,field_operations')
        ->name('field-activities.edit-request.review');

    Route::get('inventory-warehouses', function (CommodityUnitConverter $unitConverter) {
        $stockInKilogramsSql = $unitConverter->toKilogramsSql('erp_stock_levels.on_hand_quantity', 'erp_commodities.unit');
        $inventoryMovements = DB::table('erp_audit_events')
            ->where('module', 'inventory')
            ->whereIn('action', ['received', 'outgoing_recorded'])
            ->get(['action', 'payload']);
        $incomingStock = $inventoryMovements->where('action', 'received')->sum(fn (object $event): float => (float) ((json_decode((string) $event->payload, true)['quantity'] ?? 0)));
        $outgoingStock = $inventoryMovements->where('action', 'outgoing_recorded')->sum(fn (object $event): float => (float) ((json_decode((string) $event->payload, true)['quantity'] ?? 0)));

        return Inertia::render('inventory-warehouses', [
            'inventoryMetrics' => [
                'stockOnHand' => DB::table('erp_stock_levels')
                    ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                    ->selectRaw("COALESCE(SUM({$stockInKilogramsSql}), 0) as stock_on_hand_kg")
                    ->value('stock_on_hand_kg'),
                'reorderAlerts' => DB::table('erp_stock_levels')->where('status', 'reorder_due')->count(),
                'batchCount' => DB::table('erp_stock_batches')->count(),
                'depotCount' => DB::table('erp_depots')->count(),
                'transferCount' => DB::table('erp_audit_events')->where('module', 'inventory')->where('action', 'transferred')->count(),
                'reconciliationCount' => DB::table('erp_audit_events')->where('module', 'inventory')->where('action', 'reconciled')->count(),
            ],
            'stockRecords' => DB::table('erp_stock_levels')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                ->join('erp_depots', 'erp_depots.id', '=', 'erp_stock_levels.depot_id')
                ->join('erp_stock_batches', 'erp_stock_batches.id', '=', 'erp_stock_levels.batch_id')
                ->orderByDesc('erp_stock_levels.id')
                ->get([
                    'erp_stock_levels.id',
                    'erp_stock_levels.depot_id',
                    'erp_stock_levels.batch_id',
                    'erp_stock_levels.commodity_id',
                    'erp_commodities.sku',
                    'erp_commodities.name as commodity_name',
                    'erp_commodities.category',
                    'erp_commodities.unit',
                    'erp_depots.name as depot_name',
                    'erp_stock_batches.lot_number as lot_no',
                    'erp_stock_batches.supplier_name',
                    'erp_stock_batches.received_at',
                    'erp_stock_batches.expires_on',
                    'erp_stock_levels.on_hand_quantity as on_hand_qty',
                    'erp_stock_levels.capacity_quantity as capacity_qty',
                    'erp_stock_levels.reorder_threshold as reorder_point',
                    'erp_stock_levels.runway_days',
                    'erp_stock_levels.status',
                ]),
            'depots' => DB::table('erp_depots')
                ->join('erp_zones', 'erp_zones.id', '=', 'erp_depots.zone_id')
                ->orderBy('erp_zones.zone_number')
                ->orderBy('erp_depots.name')
                ->get(['erp_depots.id', 'erp_depots.name', 'erp_zones.name as zone_name']),
            'depotUtilization' => DB::table('erp_depots')
                ->leftJoin('erp_stock_levels', 'erp_stock_levels.depot_id', '=', 'erp_depots.id')
                ->leftJoin('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                ->groupBy('erp_depots.id', 'erp_depots.name', 'erp_depots.capacity_mt')
                ->orderBy('erp_depots.name')
                ->selectRaw("erp_depots.id, erp_depots.name, erp_depots.capacity_mt * 1000.0 as capacity_kg, COALESCE(SUM(CASE WHEN erp_commodities.id IS NOT NULL THEN {$stockInKilogramsSql} ELSE 0 END), 0) as on_hand_kg")
                ->get()
                ->map(fn (object $depot): array => [
                    'id' => (int) $depot->id,
                    'name' => $depot->name,
                    'capacity_kg' => $depot->capacity_kg === null ? null : (float) $depot->capacity_kg,
                    'on_hand_kg' => (float) $depot->on_hand_kg,
                ])
                ->all(),
            'recentInventoryEvents' => DB::table('erp_audit_events')
                ->leftJoin('users', 'users.id', '=', 'erp_audit_events.user_id')
                ->where('erp_audit_events.module', 'inventory')
                ->whereIn('erp_audit_events.action', ['received', 'outgoing_recorded', 'transferred', 'reconciled'])
                ->latest('erp_audit_events.id')
                ->limit(8)
                ->get([
                    'erp_audit_events.id',
                    'erp_audit_events.action',
                    'erp_audit_events.target_id',
                    'erp_audit_events.payload',
                    'erp_audit_events.created_at',
                    'users.name as user_name',
                ])
                ->map(fn (object $event): array => [
                    'id' => (int) $event->id,
                    'action' => $event->action,
                    'target_id' => $event->target_id,
                    'payload' => json_decode((string) $event->payload, true) ?: [],
                    'created_at' => (string) $event->created_at,
                    'user_name' => $event->user_name ?? 'System',
                ])
                ->all(),
            'latestReconciliation' => DB::table('erp_audit_events')
                ->leftJoin('users', 'users.id', '=', 'erp_audit_events.user_id')
                ->where('erp_audit_events.module', 'inventory')
                ->where('erp_audit_events.action', 'reconciled')
                ->latest('erp_audit_events.id')
                ->first([
                    'erp_audit_events.created_at',
                    'erp_audit_events.target_id',
                    'users.name as user_name',
                ]),
            'commodities' => DB::table('erp_commodities')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'category', 'unit']),
            'commodityRecords' => DB::table('erp_commodities')
                ->orderBy('name')
                ->get(['id', 'sku', 'name', 'category', 'grade', 'unit', 'is_hazardous', 'is_active'])
                ->map(fn (object $commodity): array => [
                    ...((array) $commodity),
                    'approval_status' => $commodity->is_active ? 'Approved' : 'Pending approval',
                ])
                ->all(),
            'batches' => DB::table('erp_stock_batches')
                ->orderByDesc('id')
                ->get(['id', 'lot_number as lot_no', 'commodity_id']),
        ]);
    })->middleware('role:executive,manager,admin,operations_director,inventory,inventory_staff,subsidy,subsidy_staff,field_operations,field_operations_staff,sales,sales_staff')->name('inventory-warehouses');

    Route::get('finance-impact', function (FinanceDashboardData $financeData) {
        return Inertia::render('finance-impact', $financeData->snapshot());
    })->middleware('role:executive,manager,admin,operations_director,finance,finance_staff')->name('finance-impact');

    Route::get('finance-impact/export/expenses', function () {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Category', 'Description', 'Vendor', 'Amount', 'Status', 'Notes']);
            DB::table('erp_expenses')->orderBy('expense_date')->orderBy('id')->get()->each(function (object $expense) use ($handle): void {
                fputcsv($handle, [$expense->expense_date, $expense->category, $expense->description, $expense->vendor, $expense->amount, $expense->status, $expense->notes]);
            });
            fclose($handle);
        }, 'finance-expenses-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    })->middleware('role:executive,admin,operations_director,finance,finance_staff')
        ->name('finance-impact.export.expenses');

    Route::post('finance-impact/quotas/{quotaId}/disbursements', [FinanceDisbursementController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,finance,finance_staff')
        ->name('finance-disbursements.store');

    Route::get('sales-commodities', function (CommodityUnitConverter $unitConverter) {
        $reorderRecommendations = DB::table('erp_stock_levels')
            ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
            ->join('erp_depots', 'erp_depots.id', '=', 'erp_stock_levels.depot_id')
            ->whereIn('erp_stock_levels.status', ['out_of_stock', 'reorder_due'])
            ->orderByRaw("CASE erp_stock_levels.status WHEN 'out_of_stock' THEN 0 ELSE 1 END")
            ->orderBy('erp_stock_levels.on_hand_quantity')
            ->limit(6)
            ->get([
                'erp_commodities.name as commodity_name',
                'erp_depots.name as depot_name',
                'erp_stock_levels.status',
                'erp_stock_levels.on_hand_quantity',
                'erp_stock_levels.reorder_threshold',
            ])
            ->map(fn (object $stock): array => [
                'title' => 'Reorder '.$stock->commodity_name,
                'description' => $stock->depot_name.' has '.number_format((float) $stock->on_hand_quantity, 2).' units available; replenish toward '.number_format((float) ($stock->reorder_threshold ?? 0), 2).' units.',
                'status' => $stock->status,
            ])
            ->values()
            ->all();
        $commoditySnapshots = DB::table('erp_commodities')
            ->leftJoin('erp_sales', 'erp_sales.commodity_id', '=', 'erp_commodities.id')
            ->leftJoin('erp_trade_contracts', 'erp_trade_contracts.commodity_id', '=', 'erp_commodities.id')
            ->where('erp_commodities.is_active', true)
            ->groupBy('erp_commodities.id', 'erp_commodities.name', 'erp_commodities.unit')
            ->orderBy('erp_commodities.name')
            ->limit(6)
            ->get([
                'erp_commodities.name',
                'erp_commodities.unit',
                DB::raw('COALESCE(AVG(erp_sales.price_per_unit), 0) as average_sale_price'),
                DB::raw('COALESCE(AVG(erp_trade_contracts.price_per_unit), 0) as average_contract_price'),
                DB::raw('COUNT(DISTINCT erp_sales.id) as sales_count'),
            ]);
        $shipments = DB::table('erp_shipments')->orderBy('estimated_arrival')->limit(6)->get(['reference', 'transport_mode', 'origin', 'destination', 'estimated_arrival', 'cargo_quantity', 'status']);
        $complianceRecords = DB::table('erp_trade_compliance_records')->orderByRaw("CASE status WHEN 'requires_review' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")->orderBy('due_date')->limit(6)->get(['document_type', 'counterparty', 'status', 'due_date']);

        return Inertia::render('sales-commodities', [
            'salesMetrics' => [
                'tradeVolume' => DB::table('erp_trade_contracts')
                    ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                    ->sum(DB::raw($unitConverter->toKilogramsSql('erp_trade_contracts.volume_quantity', 'erp_commodities.unit'))),
                'activeContracts' => DB::table('erp_trade_contracts')->where('status', 'active')->count(),
                'exportContracts' => DB::table('erp_trade_contracts')->where('contract_type', 'export')->count(),
                'tradeValue' => DB::table('erp_trade_contracts')->selectRaw('COALESCE(SUM(volume_quantity * price_per_unit), 0) AS total')->value('total'),
            ],
            'contracts' => DB::table('erp_trade_contracts')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_trade_contracts.commodity_id')
                ->orderByDesc('erp_trade_contracts.id')
                ->get([
                    'erp_trade_contracts.id',
                    'erp_trade_contracts.contract_ref',
                    'erp_trade_contracts.counterparty',
                    'erp_trade_contracts.status',
                    'erp_trade_contracts.contract_type',
                    'erp_trade_contracts.volume_quantity',
                    'erp_trade_contracts.price_per_unit',
                    'erp_commodities.name as commodity_name',
                    'erp_commodities.grade',
                    'erp_commodities.unit',
                ]),
            'commodities' => DB::table('erp_commodities')->whereIn('category', ['sugar_product', 'fertilizer'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'grade', 'unit']),
            'commodityRecords' => DB::table('erp_commodities')->whereIn('category', ['sugar_product', 'fertilizer'])->orderBy('name')->get([
                'id',
                'sku',
                'name',
                'category',
                'grade',
                'unit',
                'is_hazardous',
                'is_active',
            ])
                ->map(fn (object $commodity): array => [
                    ...((array) $commodity),
                    'approval_status' => $commodity->is_active ? 'Approved' : 'Pending approval',
                ])
                ->all(),
            'reorderRecommendations' => $reorderRecommendations,
            'commoditySnapshots' => $commoditySnapshots,
            'shipments' => $shipments,
            'complianceRecords' => $complianceRecords,
        ]);
    })->middleware('role:executive,manager,admin,operations_director,sales,sales_staff')->name('sales-commodities');

    Route::put('farmer-registry/{id}', function (Request $request, int $id) {
        $validated = $request->validate([
            'national_id' => [
                'required',
                'string',
                'max:255',
                'unique:erp_farmers,national_id,'.$id,
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'zone_id' => ['nullable', 'integer', 'exists:erp_zones,id'],
        ]);

        $updated = DB::table('erp_farmers')
            ->where('id', $id)
            ->update([
                'national_id' => $validated['national_id'],
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'] ?? null,
                'zone_id' => $validated['zone_id'] ?? null,
                'updated_at' => now(),
            ]);

        abort_if($updated === 0, 404, 'Farmer not found.');

        return redirect()
            ->route('farmer-registry')
            ->with('success', 'Farmer information updated successfully.');
    })->middleware('role:subsidy,subsidy_staff')->name('farmer-registry.update');

    Route::patch('farmer-registry/{id}/verify', function (int $id) {
        $updated = DB::table('erp_farmers')
            ->where('id', $id)
            ->update([
                'status' => 'verified',
                'biometric_verified' => true,
                'updated_at' => now(),
            ]);

        abort_if($updated === 0, 404, 'Farmer not found.');

        return redirect()
            ->route('farmer-registry')
            ->with('success', 'Farmer verified successfully.');
    })->middleware('role:subsidy,subsidy_staff')->name('farmer-registry.verify');

    Route::delete('farmer-registry/{id}', function (int $id) {
        $farmerExists = DB::table('erp_farmers')
            ->where('id', $id)
            ->exists();

        abort_unless($farmerExists, 404, 'Farmer not found.');

        $hasQuotaRecords = DB::table('erp_farmer_quotas')
            ->where('farmer_id', $id)
            ->exists();

        if ($hasQuotaRecords) {
            return redirect()
                ->route('farmer-registry')
                ->withErrors([
                    'farmer' => 'This farmer cannot be deleted because quota records already exist.',
                ]);
        }

        DB::table('erp_farmers')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('farmer-registry')
            ->with('success', 'Farmer deleted successfully.');
    })->middleware('role:subsidy,subsidy_staff')->name('farmer-registry.destroy');

    Route::get('hr-workforce', [HrController::class, 'workforce'])
        ->middleware('role:executive,manager,admin,operations_director,hr,hr_employee')
        ->name('hr-workforce');

    Route::post('hr/employees', [HrController::class, 'storeEmployee'])
        ->middleware('role:manager,admin,operations_director,hr,hr_employee')
        ->name('hr.employees.store');

    Route::post('hr/employees/{id}/update', [HrController::class, 'updateEmployee'])
        ->middleware('role:manager,admin,operations_director,hr,hr_employee')
        ->name('hr.employees.update');

    Route::post('hr/shifts', [HrController::class, 'storeShift'])
        ->middleware('role:manager,admin,operations_director,hr,hr_employee')
        ->name('hr.shifts.store');

    Route::post('hr/staffing-actions', [HrController::class, 'storeStaffingAction'])
        ->middleware('role:manager,admin,operations_director,hr,hr_employee')
        ->name('hr.staffing-actions.store');

    Route::post('hr/employees/{id}/toggle-active', [HrController::class, 'toggleEmployeeStatus'])
        ->middleware('role:manager,admin,operations_director,hr,hr_employee')
        ->name('hr.employees.toggle');

    Route::get('system-admin', function () {
        return Inertia::render('system-admin', [
            'systemMetrics' => [
                'userCount' => DB::table('users')->count(),
                'roleCount' => DB::table('erp_roles')->count(),
                'auditCount' => DB::table('erp_audit_events')->count(),
                'activeEmployeeCount' => DB::table('erp_employees')->where('is_active', true)->count(),
            ],
            'systemUsers' => DB::table('users')
                ->leftJoin('erp_employees', 'erp_employees.user_id', '=', 'users.id')
                ->orderBy('users.name')
                ->get(['users.id', 'users.name', 'users.email', 'users.role', 'erp_employees.is_active']),
            'systemRoles' => DB::table('erp_roles')->orderBy('name')->get(['id', 'code', 'name', 'description']),
            'auditEvents' => DB::table('erp_audit_events')
                ->leftJoin('users', 'users.id', '=', 'erp_audit_events.user_id')
                ->orderByDesc('erp_audit_events.id')
                ->limit(200)
                ->get(['erp_audit_events.id', 'erp_audit_events.action', 'erp_audit_events.module', 'erp_audit_events.created_at', 'users.name as user_name']),
        ]);
    })->middleware('role:admin,operations_director')->name('system-admin');

    Route::get('system-settings', function () {
        $database = DB::connection()->getDatabaseName();

        return Inertia::render('system-settings', [
            'databaseStatus' => [
                'driver' => DB::connection()->getDriverName(),
                'database' => $database,
                'connected' => DB::connection()->getPdo() !== null,
                'appName' => config('app.name'),
                'locale' => config('app.locale'),
                'timezone' => config('app.timezone'),
                'farmers' => DB::table('erp_farmers')->count(),
                'stockRecords' => DB::table('erp_stock_levels')->count(),
                'contracts' => DB::table('erp_trade_contracts')->count(),
                'employees' => DB::table('erp_employees')->count(),
            ],
            'auditEvents' => DB::table('erp_audit_events')
                ->leftJoin('users', 'users.id', '=', 'erp_audit_events.user_id')
                ->orderByDesc('erp_audit_events.id')
                ->limit(200)
                ->get(['erp_audit_events.id', 'erp_audit_events.action', 'erp_audit_events.module', 'erp_audit_events.created_at', 'users.name as user_name']),
        ]);
    })->middleware('role:manager,admin,operations_director')->name('system-settings');

    Route::get('system-settings/export', function () {
        $configuration = [
            'application' => config('app.name'),
            'database_driver' => DB::connection()->getDriverName(),
            'database' => DB::connection()->getDatabaseName(),
            'locale' => config('app.locale'),
            'timezone' => config('app.timezone'),
            'record_counts' => [
                'farmers' => DB::table('erp_farmers')->count(),
                'stock_levels' => DB::table('erp_stock_levels')->count(),
                'trade_contracts' => DB::table('erp_trade_contracts')->count(),
                'employees' => DB::table('erp_employees')->count(),
            ],
        ];

        return response()->streamDownload(
            fn () => print (json_encode($configuration, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)),
            'system-configuration.json',
            ['Content-Type' => 'application/json'],
        );
    })->middleware('role:manager,admin,operations_director')->name('system-settings.export');

    Route::get('system-admin/audit-export', function () {
        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'w');

            if ($stream === false) {
                throw new RuntimeException('Unable to open the audit export stream.');
            }

            fputcsv($stream, ['id', 'user', 'action', 'module', 'target_type', 'target_id', 'payload', 'created_at'], escape: '');

            foreach (DB::table('erp_audit_events')
                ->leftJoin('users', 'users.id', '=', 'erp_audit_events.user_id')
                ->orderBy('erp_audit_events.id')
                ->select([
                    'erp_audit_events.id',
                    'users.name as user_name',
                    'erp_audit_events.action',
                    'erp_audit_events.module',
                    'erp_audit_events.target_type',
                    'erp_audit_events.target_id',
                    'erp_audit_events.payload',
                    'erp_audit_events.created_at',
                ])
                ->cursor() as $event) {
                fputcsv($stream, [
                    $event->id,
                    $event->user_name,
                    $event->action,
                    $event->module,
                    $event->target_type,
                    $event->target_id,
                    $event->payload,
                    $event->created_at,
                ], escape: '');
            }

            fclose($stream);
        }, 'security-audit.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    })->middleware('role:admin,operations_director')->name('system-admin.audit-export');

    Route::post('farmers', [FarmerController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmers.store');
    Route::put('farmers/{farmer}', [FarmerController::class, 'update'])
        ->whereNumber('farmer')
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmers.update');
    Route::delete('farmers/{farmer}', [FarmerController::class, 'destroy'])
        ->whereNumber('farmer')
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmers.destroy');

    Route::post('farmer-quotas', [FarmerQuotaController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmer-quotas.store');
    Route::put('farmer-quotas/{farmerQuota}', [FarmerQuotaController::class, 'update'])
        ->whereNumber('farmerQuota')
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmer-quotas.update');
    Route::delete('farmer-quotas/{farmerQuota}', [FarmerQuotaController::class, 'destroy'])
        ->whereNumber('farmerQuota')
        ->middleware('role:manager,admin,operations_director,subsidy,subsidy_staff')
        ->name('farmer-quotas.destroy');

    Route::post('commodities', [CommodityController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,sales,sales_staff,inventory,inventory_staff')
        ->name('commodities.store');
    Route::put('commodities/{commodity}', [CommodityController::class, 'update'])
        ->whereNumber('commodity')
        ->middleware('role:manager,admin,operations_director,sales,sales_staff,inventory,inventory_staff')
        ->name('commodities.update');
    Route::delete('commodities/{commodity}', [CommodityController::class, 'destroy'])
        ->whereNumber('commodity')
        ->middleware('role:manager,admin,operations_director,sales,sales_staff,inventory,inventory_staff')
        ->name('commodities.destroy');

    Route::post('system/users', [SystemAccessController::class, 'storeUser'])
        ->middleware('role:admin,operations_director')
        ->name('system-users.store');
    Route::put('system/users/{user}', [SystemAccessController::class, 'updateUser'])
        ->whereNumber('user')
        ->middleware('role:admin,operations_director')
        ->name('system-users.update');
    Route::put('system/roles/{role}', [SystemAccessController::class, 'updateRole'])
        ->whereNumber('role')
        ->middleware('role:admin,operations_director')
        ->name('system-roles.update');

    Route::post('stock-levels', [StockLevelController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,inventory,inventory_staff')
        ->name('stock-levels.store');
    Route::put('stock-levels/{stockLevel}', [StockLevelController::class, 'update'])
        ->whereNumber('stockLevel')
        ->middleware('role:manager,admin,operations_director,inventory,inventory_staff')
        ->name('stock-levels.update');
    Route::delete('stock-levels/{stockLevel}', [StockLevelController::class, 'destroy'])
        ->whereNumber('stockLevel')
        ->middleware('role:manager,admin,operations_director,inventory,inventory_staff')
        ->name('stock-levels.destroy');
    Route::post('stock-transfers', [StockMovementController::class, 'transfer'])
        ->middleware('role:manager,admin,operations_director,inventory,inventory_staff')
        ->name('stock-transfers.store');
    Route::post('stock-reconciliations', [StockMovementController::class, 'reconcile'])
        ->middleware('role:manager,admin,operations_director,inventory,inventory_staff')
        ->name('stock-reconciliations.store');

    Route::post('trade-contracts', [TradeContractController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,sales,sales_staff')
        ->name('trade-contracts.store');
    Route::put('trade-contracts/{tradeContract}', [TradeContractController::class, 'update'])
        ->whereNumber('tradeContract')
        ->middleware('role:manager,admin,operations_director,sales,sales_staff')
        ->name('trade-contracts.update');
    Route::delete('trade-contracts/{tradeContract}', [TradeContractController::class, 'destroy'])
        ->whereNumber('tradeContract')
        ->middleware('role:manager,admin,operations_director,sales,sales_staff')
        ->name('trade-contracts.destroy');

    Route::post('employees', [EmployeeController::class, 'store'])
        ->middleware('role:manager,admin,operations_director,hr')
        ->name('employees.store');
    Route::put('employees/{employee}', [EmployeeController::class, 'update'])
        ->whereNumber('employee')
        ->middleware('role:manager,admin,operations_director,hr')
        ->name('employees.update');
    Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])
        ->whereNumber('employee')
        ->middleware('role:manager,admin,operations_director,hr')
        ->name('employees.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
