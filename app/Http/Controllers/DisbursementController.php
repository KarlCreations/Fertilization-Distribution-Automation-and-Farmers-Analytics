<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisbursementController extends Controller
{
    public function record(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0'],
            'delivery_status' => ['required', 'in:pending,in_transit,delivered,failed'],
            'delivery_reference' => ['nullable', 'string', 'max:100'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $quantity = (float) $validated['quantity'];

        DB::transaction(function () use ($id, $quantity, $validated, $request) {
            $quota = DB::table('erp_farmer_quotas')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->where('erp_farmer_quotas.id', $id)
                ->lockForUpdate()
                ->first(['erp_farmer_quotas.*', 'erp_commodities.name as commodity_name', 'erp_commodities.unit']);

            if (! $quota) {
                throw ValidationException::withMessages([
                    'quantity' => 'The allocation record could not be found.',
                ]);
            }

            $allocated = (float) $quota->allocated_quantity;
            $disbursed = (float) ($quota->disbursed_quantity ?? 0);
            $remaining = $allocated - $disbursed;

            if ($quantity > $remaining) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'You can only disburse up to %.2f %s for this allocation.',
                        max(0, $remaining),
                        $quota->unit,
                    ),
                ]);
            }

            $stock = DB::table('erp_stock_levels')
                ->where('commodity_id', $quota->commodity_id)
                ->where('on_hand_quantity', '>=', $quantity)
                ->orderByDesc('on_hand_quantity')
                ->lockForUpdate()
                ->first();

            if ($stock === null) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient {$quota->commodity_name} inventory for this outgoing delivery.",
                ]);
            }

            $nextStockQuantity = (float) $stock->on_hand_quantity - $quantity;
            $stockStatus = $nextStockQuantity <= (float) ($stock->out_of_stock_threshold ?? 0)
                ? 'out_of_stock'
                : (($stock->reorder_threshold !== null && $nextStockQuantity <= (float) $stock->reorder_threshold) ? 'reorder_due' : 'optimal');

            DB::table('erp_disbursement_records')->insert([
                'farmer_quota_id' => $id,
                'quantity' => $quantity,
                'delivery_status' => $validated['delivery_status'],
                'delivery_reference' => $validated['delivery_reference'] ?? null,
                'delivered_at' => $validated['delivery_status'] === 'delivered' ? now() : null,
                'delivery_notes' => $validated['delivery_notes'] ?? null,
                'recorded_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('erp_stock_levels')->where('id', $stock->id)->update([
                'on_hand_quantity' => $nextStockQuantity,
                'status' => $stockStatus,
                'updated_at' => now(),
            ]);

            DB::table('erp_farmer_quotas')
                ->where('id', $id)
                ->update([
                    'disbursed_quantity' => $disbursed + $quantity,
                ]);

            DB::table('erp_audit_events')->insert([
                'user_id' => $request->user()->id,
                'action' => 'outgoing_recorded',
                'module' => 'inventory',
                'target_type' => 'erp_stock_level',
                'target_id' => (string) $stock->id,
                'payload' => json_encode([
                    'farmer_quota_id' => $id,
                    'quantity' => $quantity,
                    'delivery_status' => $validated['delivery_status'],
                    'delivery_reference' => $validated['delivery_reference'] ?? null,
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Disbursement recorded successfully.'
        );
    }

    public function history($id)
    {
        $quota = DB::table('erp_farmer_quotas as q')
            ->join('erp_farmers as f', 'f.id', '=', 'q.farmer_id')
            ->join('erp_commodities as c', 'c.id', '=', 'q.commodity_id')
            ->join('erp_subsidy_cycles as sc', 'sc.id', '=', 'q.subsidy_cycle_id')
            ->where('q.id', $id)
            ->select(
                'q.id',
                'q.allocated_quantity',
                'q.disbursed_quantity',
                'f.full_name as farmer_name',
                'c.name as commodity_name',
                'sc.name as cycle_name'
            )
            ->first();

        if (! $quota) {
            return response()->json([
                'message' => 'Allocation record not found.',
            ], 404);
        }

        $records = DB::table('erp_disbursement_records as dr')
            ->leftJoin('users as u', 'u.id', '=', 'dr.recorded_by')
            ->where('dr.farmer_quota_id', $id)
            ->orderByDesc('dr.created_at')
            ->select(
                'dr.id',
                'dr.quantity',
                'dr.delivery_status',
                'dr.delivery_reference',
                'dr.delivered_at',
                'dr.delivery_notes',
                'dr.created_at',
                'u.name as recorded_by'
            )
            ->get();

        return response()->json([
            'quota' => $quota,
            'records' => $records,
        ]);
    }
}
