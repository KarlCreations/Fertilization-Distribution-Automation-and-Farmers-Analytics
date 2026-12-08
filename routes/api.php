<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('farmer')->middleware(['farmer.portal'])->group(function (): void {
    Route::post('register', function (Request $request) {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'max:255'],
        ]);

        $farmer = DB::transaction(function () use ($validated): object {
            $existing = DB::table('erp_farmers')->where('national_id', $validated['national_id'])->first(['id', 'national_id', 'full_name', 'status']);
            if ($existing !== null) {
                return $existing;
            }

            $id = DB::table('erp_farmers')->insertGetId([
                'national_id' => $validated['national_id'],
                'full_name' => $validated['full_name'],
                'status' => 'pending_verification',
                'biometric_verified' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('erp_farmers')->where('id', $id)->first(['id', 'national_id', 'full_name', 'status']);
        });

        return response()->json(['farmer' => $farmer], 201);
    });

    Route::get('portal', function (Request $request) {
        $farmerId = $request->header('X-Farmer-ID');
        $validationId = $request->header('X-Farmer-Validation-ID');
        abort_unless(is_string($farmerId) && ctype_digit($farmerId), 422, 'A farmer ID is required.');
        abort_unless(is_string($validationId) && $validationId !== '', 422, 'Company validation is required.');

        $farmer = DB::table('erp_farmers')
            ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_farmers.zone_id')
            ->where('erp_farmers.id', (int) $farmerId)
            ->where('erp_farmers.national_id', $validationId)
            ->first([
                'erp_farmers.id',
                'erp_farmers.national_id',
                'erp_farmers.full_name',
                'erp_farmers.phone',
                'erp_farmers.status',
                'erp_zones.name as zone_name',
            ]);
        abort_if($farmer === null, 404, 'Farmer record not found.');

        return response()->json([
            'profile' => $farmer,
            'quotas' => DB::table('erp_farmer_quotas')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->join('erp_subsidy_cycles', 'erp_subsidy_cycles.id', '=', 'erp_farmer_quotas.subsidy_cycle_id')
                ->where('erp_farmer_quotas.farmer_id', $farmer->id)
                ->latest('erp_farmer_quotas.id')
                ->get([
                    'erp_farmer_quotas.id',
                    'erp_commodities.name as commodity_name',
                    'erp_subsidy_cycles.name as cycle_name',
                    'erp_farmer_quotas.allocated_quantity',
                    'erp_farmer_quotas.disbursed_quantity',
                    'erp_farmer_quotas.status',
                ]),
            'offerings' => DB::table('erp_subsidy_cycles')
                ->leftJoin('erp_commodities', 'erp_commodities.id', '=', 'erp_subsidy_cycles.commodity_id')
                ->whereIn('erp_subsidy_cycles.status', ['open', 'active'])
                ->where(function ($query): void {
                    $query->whereNull('erp_subsidy_cycles.starts_on')->orWhereDate('erp_subsidy_cycles.starts_on', '<=', now());
                })
                ->where(function ($query): void {
                    $query->whereNull('erp_subsidy_cycles.ends_on')->orWhereDate('erp_subsidy_cycles.ends_on', '>=', now());
                })
                ->latest('erp_subsidy_cycles.id')
                ->get(['erp_subsidy_cycles.id', 'erp_subsidy_cycles.name', 'erp_subsidy_cycles.fiscal_period', 'erp_subsidy_cycles.starts_on', 'erp_subsidy_cycles.ends_on', 'erp_subsidy_cycles.available_qty', 'erp_commodities.name as commodity_name']),
            'activities' => DB::table('erp_field_activities')
                ->leftJoin('erp_zones', 'erp_zones.id', '=', 'erp_field_activities.zone_id')
                ->where('erp_field_activities.farmer_id', $farmer->id)
                ->latest('erp_field_activities.id')
                ->limit(20)
                ->get(['erp_field_activities.id', 'erp_field_activities.activity_type', 'erp_field_activities.scheduled_at', 'erp_field_activities.status', 'erp_zones.name as zone_name']),
        ]);
    });

    Route::post('portal/allocations', function (Request $request) {
        $farmerId = $request->header('X-Farmer-ID');
        $validationId = $request->header('X-Farmer-Validation-ID');

        abort_unless(is_string($farmerId) && ctype_digit($farmerId), 422, 'A farmer ID is required.');
        abort_unless(is_string($validationId) && $validationId !== '', 422, 'Company validation is required.');

        $validated = $request->validate([
            'offering_id' => ['required', 'integer'],
            'requested_qty' => ['required', 'numeric', 'min:0.01'],
        ]);

        $farmer = DB::table('erp_farmers')
            ->where('id', (int) $farmerId)
            ->where('national_id', $validationId)
            ->first(['id']);
        abort_if($farmer === null, 404, 'Farmer record not found.');

        $quota = DB::transaction(function () use ($validated, $farmer): object {
            $offering = DB::table('erp_subsidy_cycles')
                ->where('id', $validated['offering_id'])
                ->whereIn('status', ['open', 'active'])
                ->where(function ($query): void {
                    $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', now());
                })
                ->where(function ($query): void {
                    $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', now());
                })
                ->lockForUpdate()
                ->first(['id', 'commodity_id', 'available_qty']);

            abort_if($offering === null, 404, 'Subsidy offering not found or closed.');
            abort_if((float) $offering->available_qty < (float) $validated['requested_qty'], 422, 'The requested quantity is not available.');

            $quotaId = DB::table('erp_farmer_quotas')->insertGetId([
                'farmer_id' => $farmer->id,
                'subsidy_cycle_id' => $offering->id,
                'commodity_id' => $offering->commodity_id,
                'allocated_quantity' => $validated['requested_qty'],
                'disbursed_quantity' => 0,
                'status' => 'pending',
            ]);

            DB::table('erp_subsidy_cycles')
                ->where('id', $offering->id)
                ->decrement('available_qty', $validated['requested_qty']);

            return DB::table('erp_farmer_quotas')->where('id', $quotaId)->first();
        });

        return response()->json(['message' => 'Allocation request submitted.', 'quota' => $quota], 201);
    });
});
