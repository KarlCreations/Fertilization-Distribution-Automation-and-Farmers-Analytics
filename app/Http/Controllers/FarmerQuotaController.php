<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FarmerQuotaController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($data, $request): void {
            $now = now();
            $quotaId = DB::table('erp_farmer_quotas')->insertGetId($data);

            DB::table('erp_audit_events')->insert([
                'user_id' => $request->user()->id,
                'action' => 'created',
                'module' => 'subsidy',
                'target_type' => 'erp_farmer_quota',
                'target_id' => (string) $quotaId,
                'payload' => json_encode($data, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return to_route('farmer-registry')->with('success', 'Farmer quota saved.');
    }

    public function update(Request $request, int $farmerQuota): RedirectResponse
    {
        $data = $this->validatedData($request, $farmerQuota);

        DB::transaction(function () use ($data, $request, $farmerQuota): void {
            abort_if(DB::table('erp_farmer_quotas')->where('id', $farmerQuota)->doesntExist(), 404);

            $now = now();
            DB::table('erp_farmer_quotas')->where('id', $farmerQuota)->update($data);
            DB::table('erp_audit_events')->insert([
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'module' => 'subsidy',
                'target_type' => 'erp_farmer_quota',
                'target_id' => (string) $farmerQuota,
                'payload' => json_encode($data, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return to_route('farmer-registry')->with('success', 'Farmer quota updated.');
    }

    public function destroy(Request $request, int $farmerQuota): RedirectResponse
    {
        DB::transaction(function () use ($request, $farmerQuota): void {
            abort_if(DB::table('erp_farmer_quotas')->where('id', $farmerQuota)->doesntExist(), 404);

            $now = now();
            DB::table('erp_farmer_quotas')->where('id', $farmerQuota)->delete();
            DB::table('erp_audit_events')->insert([
                'user_id' => $request->user()->id,
                'action' => 'deleted',
                'module' => 'subsidy',
                'target_type' => 'erp_farmer_quota',
                'target_id' => (string) $farmerQuota,
                'payload' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return to_route('farmer-registry')->with('success', 'Farmer quota deleted.');
    }

    /**
     * @return array<string, int|float|string>
     */
    private function validatedData(Request $request, ?int $farmerQuota = null): array
    {
        $cycleIdColumn = Schema::hasColumn('erp_farmer_quotas', 'subsidy_cycle_id') ? 'subsidy_cycle_id' : 'cycle_id';
        $allocatedQuantityColumn = Schema::hasColumn('erp_farmer_quotas', 'allocated_quantity') ? 'allocated_quantity' : 'allocated_qty';
        $disbursedQuantityColumn = Schema::hasColumn('erp_farmer_quotas', 'disbursed_quantity') ? 'disbursed_quantity' : 'disbursed_qty';
        $data = $request->validate([
            'farmer_id' => ['required', 'integer', 'exists:erp_farmers,id'],
            'subsidy_cycle_id' => ['required', 'integer', 'exists:erp_subsidy_cycles,id'],
            'commodity_id' => [
                'required',
                'integer',
                Rule::exists('erp_commodities', 'id')->where(function (Builder $query): void {
                    if (Schema::hasColumn('erp_commodities', 'is_active')) {
                        $query->where('is_active', true);
                    }
                }),
            ],
            'allocated_quantity' => ['required', 'numeric', 'min:0'],
            'disbursed_quantity' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected', 'scheduled', 'ready_for_pickup', 'released', 'completed'])],
        ]);

        if ((float) $data['disbursed_quantity'] > (float) $data['allocated_quantity']) {
            throw ValidationException::withMessages([
                'disbursed_quantity' => 'Disbursed quantity cannot exceed the allocated quantity.',
            ]);
        }

        $uniqueRule = Rule::unique('erp_farmer_quotas', 'farmer_id')
            ->where($cycleIdColumn, $data['subsidy_cycle_id'])
            ->where('commodity_id', $data['commodity_id']);

        if ($farmerQuota !== null) {
            $uniqueRule->ignore($farmerQuota);
        }

        $request->validate(['farmer_id' => [$uniqueRule]]);

        $quotaData = [
            'farmer_id' => $data['farmer_id'],
            $cycleIdColumn => $data['subsidy_cycle_id'],
            'commodity_id' => $data['commodity_id'],
            $allocatedQuantityColumn => $data['allocated_quantity'],
            $disbursedQuantityColumn => $data['disbursed_quantity'],
        ];

        if (Schema::hasColumn('erp_farmer_quotas', 'status') && array_key_exists('status', $data)) {
            $quotaData['status'] = $data['status'];
        }

        return $quotaData;
    }
}
