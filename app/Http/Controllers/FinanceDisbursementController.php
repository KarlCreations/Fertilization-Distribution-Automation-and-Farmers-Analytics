<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceDisbursementController extends Controller
{
    public function store(Request $request, int $quotaId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
        ]);
        $quantity = (float) $validated['quantity'];

        DB::transaction(function () use ($request, $quotaId, $quantity): void {
            $quota = DB::table('erp_farmer_quotas')
                ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_farmer_quotas.commodity_id')
                ->where('erp_farmer_quotas.id', $quotaId)
                ->lockForUpdate()
                ->first(['erp_farmer_quotas.*', 'erp_commodities.unit']);

            abort_if($quota === null, 404);

            $remaining = (float) $quota->allocated_quantity - (float) $quota->disbursed_quantity;

            if ($quantity > $remaining) {
                throw ValidationException::withMessages([
                    'quantity' => "The quantity cannot exceed the remaining allocation of {$remaining} {$quota->unit}.",
                ]);
            }

            DB::table('erp_farmer_quotas')
                ->where('id', $quotaId)
                ->increment('disbursed_quantity', $quantity);

            DB::table('erp_audit_events')->insert([
                'user_id' => $request->user()->id,
                'action' => 'disbursement.recorded',
                'module' => 'finance',
                'target_type' => 'erp_farmer_quota',
                'target_id' => (string) $quotaId,
                'payload' => json_encode(['quantity' => $quantity, 'unit' => $quota->unit], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('status', 'Disbursement recorded against the quota.');
    }
}
