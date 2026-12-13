<?php

namespace App\Http\Controllers;

use App\Services\CommodityUnitConverter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function transfer(Request $request, CommodityUnitConverter $unitConverter): RedirectResponse
    {
        $data = $request->validate([
            'source_stock_level_id' => ['required', 'integer', 'exists:erp_stock_levels,id'],
            'destination_depot_id' => ['required', 'integer', 'exists:erp_depots,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $source = DB::table('erp_stock_levels')
                ->where('id', $data['source_stock_level_id'])
                ->lockForUpdate()
                ->first();

            if ($source === null) {
                throw ValidationException::withMessages(['source_stock_level_id' => 'The selected source stock is no longer available.']);
            }

            if ((int) $source->depot_id === (int) $data['destination_depot_id']) {
                throw ValidationException::withMessages(['destination_depot_id' => 'Choose a different destination depot.']);
            }

            $quantity = (float) $data['quantity'];
            $sourceQuantity = (float) $source->on_hand_quantity;

            if ($quantity > $sourceQuantity) {
                throw ValidationException::withMessages(['quantity' => 'The transfer quantity cannot exceed the source depot stock.']);
            }

            $destination = DB::table('erp_depots')
                ->where('id', $data['destination_depot_id'])
                ->lockForUpdate()
                ->first();

            if ($destination === null) {
                throw ValidationException::withMessages(['destination_depot_id' => 'The selected destination depot is no longer available.']);
            }

            $destinationStock = DB::table('erp_stock_levels')
                ->where('depot_id', $destination->id)
                ->where('batch_id', $source->batch_id)
                ->lockForUpdate()
                ->first();
            $destinationQuantity = (float) ($destinationStock->on_hand_quantity ?? 0);
            $nextDestinationQuantity = $destinationQuantity + $quantity;

            if ($destinationStock !== null && $destinationStock->capacity_quantity !== null
                && $nextDestinationQuantity > (float) $destinationStock->capacity_quantity) {
                throw ValidationException::withMessages(['quantity' => 'The transfer would exceed the destination stock capacity.']);
            }

            $unit = (string) DB::table('erp_commodities')->where('id', $source->commodity_id)->value('unit');

            if ($destination->capacity_mt !== null) {
                $depotQuantityKg = (float) DB::table('erp_stock_levels')
                    ->join('erp_commodities', 'erp_commodities.id', '=', 'erp_stock_levels.commodity_id')
                    ->where('erp_stock_levels.depot_id', $destination->id)
                    ->selectRaw('COALESCE(SUM('.$unitConverter->toKilogramsSql('erp_stock_levels.on_hand_quantity', 'erp_commodities.unit').'), 0) as total_kg')
                    ->value('total_kg');
                $quantityKg = $unitConverter->toKilograms($quantity, $unit);

                if ($depotQuantityKg + $quantityKg > (float) $destination->capacity_mt * 1000) {
                    throw ValidationException::withMessages(['quantity' => 'The transfer would exceed the destination depot capacity.']);
                }
            }

            $now = now();
            $nextSourceQuantity = $sourceQuantity - $quantity;
            DB::table('erp_stock_levels')->where('id', $source->id)->update([
                'on_hand_quantity' => $nextSourceQuantity,
                'status' => $this->statusFor($nextSourceQuantity, $source->reorder_threshold, $source->out_of_stock_threshold),
                'updated_at' => $now,
            ]);

            if ($destinationStock === null) {
                $destinationStockId = DB::table('erp_stock_levels')->insertGetId([
                    'depot_id' => $destination->id,
                    'batch_id' => $source->batch_id,
                    'commodity_id' => $source->commodity_id,
                    'on_hand_quantity' => $nextDestinationQuantity,
                    'capacity_quantity' => null,
                    'reorder_threshold' => $source->reorder_threshold,
                    'out_of_stock_threshold' => $source->out_of_stock_threshold,
                    'runway_days' => null,
                    'status' => $this->statusFor($nextDestinationQuantity, $source->reorder_threshold, $source->out_of_stock_threshold),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $destinationStockId = $destinationStock->id;
                DB::table('erp_stock_levels')->where('id', $destinationStockId)->update([
                    'on_hand_quantity' => $nextDestinationQuantity,
                    'status' => $this->statusFor($nextDestinationQuantity, $destinationStock->reorder_threshold, $destinationStock->out_of_stock_threshold),
                    'updated_at' => $now,
                ]);
            }

            $this->audit($request, 'transferred', 'erp_stock_transfer', (string) $source->id, [
                'source_stock_level_id' => $source->id,
                'destination_stock_level_id' => $destinationStockId,
                'source_depot_id' => $source->depot_id,
                'destination_depot_id' => $destination->id,
                'batch_id' => $source->batch_id,
                'quantity' => $quantity,
                'unit' => $unit,
            ], $now);
        });

        return to_route('inventory-warehouses')->with('success', 'Stock transfer completed.');
    }

    public function reconcile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'stock_level_id' => ['required', 'integer', 'exists:erp_stock_levels,id'],
            'counted_qty' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $stock = DB::table('erp_stock_levels')
                ->where('id', $data['stock_level_id'])
                ->lockForUpdate()
                ->first();

            if ($stock === null) {
                throw ValidationException::withMessages(['stock_level_id' => 'The selected stock record is no longer available.']);
            }

            $previousQuantity = (float) $stock->on_hand_quantity;
            $countedQuantity = (float) $data['counted_qty'];
            $unit = (string) DB::table('erp_commodities')->where('id', $stock->commodity_id)->value('unit');
            $now = now();

            DB::table('erp_stock_levels')->where('id', $stock->id)->update([
                'on_hand_quantity' => $countedQuantity,
                'status' => $this->statusFor($countedQuantity, $stock->reorder_threshold, $stock->out_of_stock_threshold),
                'updated_at' => $now,
            ]);

            $this->audit($request, 'reconciled', 'erp_stock_level', (string) $stock->id, [
                'previous_qty' => $previousQuantity,
                'counted_qty' => $countedQuantity,
                'variance_qty' => $countedQuantity - $previousQuantity,
                'unit' => $unit,
                'reason' => $data['reason'] ?? null,
            ], $now);
        });

        return to_route('inventory-warehouses')->with('success', 'Inventory count reconciled.');
    }

    private function statusFor(float $quantity, mixed $reorderPoint, mixed $outOfStockThreshold): string
    {
        if ($quantity <= (float) ($outOfStockThreshold ?? 0)) {
            return 'out_of_stock';
        }

        if ($reorderPoint !== null && $quantity <= (float) $reorderPoint) {
            return 'reorder_due';
        }

        return 'optimal';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function audit(Request $request, string $action, string $targetType, string $targetId, array $payload, mixed $timestamp): void
    {
        DB::table('erp_audit_events')->insert([
            'user_id' => $request->user()->id,
            'action' => $action,
            'module' => 'inventory',
            'target_type' => $targetType,
            'target_id' => $targetId,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }
}
