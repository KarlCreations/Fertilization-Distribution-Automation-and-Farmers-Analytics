<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

function createStockMovementContext(string $sourceUnit): array
{
    $now = now();
    $regionId = DB::table('erp_regions')->insertGetId([
        'code' => 'MOV-REG-'.fake()->unique()->numerify('###'),
        'name' => 'Movement Test Region',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $zoneId = DB::table('erp_zones')->insertGetId([
        'region_id' => $regionId,
        'zone_no' => 1,
        'name' => 'Movement Test Zone',
    ]);
    $sourceDepotId = DB::table('erp_depots')->insertGetId([
        'zone_id' => $zoneId,
        'code' => 'MOV-SRC-'.fake()->unique()->numerify('###'),
        'name' => 'Movement Source Depot',
        'facility_type' => 'warehouse',
        'capacity_mt' => 500,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $destinationDepotId = DB::table('erp_depots')->insertGetId([
        'zone_id' => $zoneId,
        'code' => 'MOV-DST-'.fake()->unique()->numerify('###'),
        'name' => 'Movement Destination Depot',
        'facility_type' => 'warehouse',
        'capacity_mt' => 100,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $sourceCommodityId = DB::table('erp_commodities')->insertGetId([
        'sku' => 'MOV-SRC-'.fake()->unique()->numerify('###'),
        'name' => 'Source Commodity',
        'category' => 'fertilizer',
        'unit' => $sourceUnit,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $destinationCommodityId = $sourceUnit === 'MT'
        ? $sourceCommodityId
        : DB::table('erp_commodities')->insertGetId([
            'sku' => 'MOV-MT-'.fake()->unique()->numerify('###'),
            'name' => 'Metric Tonne Commodity',
            'category' => 'general',
            'unit' => 'MT',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    $sourceBatchId = DB::table('erp_stock_batches')->insertGetId([
        'lot_no' => 'MOV-SRC-LOT-'.fake()->unique()->numerify('###'),
        'commodity_id' => $sourceCommodityId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $destinationBatchId = DB::table('erp_stock_batches')->insertGetId([
        'lot_no' => 'MOV-DST-LOT-'.fake()->unique()->numerify('###'),
        'commodity_id' => $destinationCommodityId,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $sourceStockLevelId = DB::table('erp_stock_levels')->insertGetId([
        'depot_id' => $sourceDepotId,
        'batch_id' => $sourceBatchId,
        'commodity_id' => $sourceCommodityId,
        'on_hand_qty' => 10,
        'status' => 'optimal',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $destinationStockLevelId = DB::table('erp_stock_levels')->insertGetId([
        'depot_id' => $destinationDepotId,
        'batch_id' => $destinationBatchId,
        'commodity_id' => $destinationCommodityId,
        'on_hand_qty' => 99,
        'status' => 'optimal',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return compact('sourceStockLevelId', 'destinationStockLevelId', 'destinationDepotId');
}

it('does not compare non-mt transfer quantities with a depot capacity measured in mt', function () {
    $context = createStockMovementContext('kg');
    $inventoryStaff = User::factory()->create(['role' => 'inventory_staff']);

    $this->actingAs($inventoryStaff)
        ->from(route('inventory-warehouses'))
        ->post(route('stock-transfers.store'), [
            'source_stock_level_id' => $context['sourceStockLevelId'],
            'destination_depot_id' => $context['destinationDepotId'],
            'quantity' => 2,
        ])
        ->assertRedirect(route('inventory-warehouses'));

    $this->assertDatabaseHas('erp_stock_levels', [
        'id' => $context['sourceStockLevelId'],
        'on_hand_qty' => 8,
    ]);
    $this->assertDatabaseHas('erp_stock_levels', [
        'id' => $context['destinationStockLevelId'],
        'on_hand_qty' => 99,
    ]);
    $this->assertDatabaseHas('erp_stock_levels', [
        'depot_id' => $context['destinationDepotId'],
        'on_hand_qty' => 2,
    ]);
});

it('rejects an mt transfer that would exceed destination depot capacity', function () {
    $context = createStockMovementContext('MT');
    $inventoryStaff = User::factory()->create(['role' => 'inventory_staff']);

    $this->actingAs($inventoryStaff)
        ->from(route('inventory-warehouses'))
        ->post(route('stock-transfers.store'), [
            'source_stock_level_id' => $context['sourceStockLevelId'],
            'destination_depot_id' => $context['destinationDepotId'],
            'quantity' => 2,
        ])
        ->assertRedirect(route('inventory-warehouses'))
        ->assertSessionHasErrors([
            'quantity' => 'The transfer would exceed the destination depot capacity.',
        ]);

    $this->assertDatabaseHas('erp_stock_levels', [
        'id' => $context['sourceStockLevelId'],
        'on_hand_qty' => 10,
    ]);
    $this->assertDatabaseHas('erp_stock_levels', [
        'id' => $context['destinationStockLevelId'],
        'on_hand_qty' => 99,
    ]);
});
