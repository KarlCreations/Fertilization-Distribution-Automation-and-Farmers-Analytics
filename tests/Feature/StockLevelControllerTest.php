<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function createInventoryReceiptContext(): array
{
    $regionId = DB::table('erp_regions')->insertGetId([
        'code' => 'INV-REG-'.fake()->unique()->numerify('###'),
        'name' => 'Inventory Test Region',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $zoneId = DB::table('erp_zones')->insertGetId([
        'region_id' => $regionId,
        'zone_no' => 1,
        'name' => 'Inventory Test Zone',
    ]);
    $depotId = DB::table('erp_depots')->insertGetId([
        'zone_id' => $zoneId,
        'code' => 'INV-DEP-'.fake()->unique()->numerify('###'),
        'name' => 'Inventory Test Depot',
        'facility_type' => 'warehouse',
        'capacity_mt' => 1000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $commodityId = DB::table('erp_commodities')->insertGetId([
        'sku' => 'INV-FERT-'.fake()->unique()->numerify('###'),
        'name' => 'Test Fertilizer',
        'category' => 'fertilizer',
        'unit' => 'kg',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return compact('depotId', 'commodityId');
}

function inventoryReceiptPayload(array $context, array $overrides = []): array
{
    return [...[
        'depot_id' => $context['depotId'],
        'commodity_id' => $context['commodityId'],
        'lot_no' => 'INV-LOT-'.fake()->unique()->numerify('###'),
        'supplier_name' => 'Test Supplier',
        'received_at' => '2026-12-01',
        'expires_on' => '2027-06-01',
        'on_hand_qty' => 200.5,
        'capacity_qty' => 500,
        'reorder_point' => 20,
        'runway_days' => 45,
    ], ...$overrides];
}

it('records a stock receipt with batch dates, unit-based quantity and an audit event', function () {
    $this->travelTo('2026-12-08 12:00:00');
    $context = createInventoryReceiptContext();
    $inventoryStaff = User::factory()->create(['role' => 'inventory_staff']);
    $payload = inventoryReceiptPayload($context, ['lot_no' => 'FERT-LOT-100']);

    $this->actingAs($inventoryStaff)
        ->from(route('inventory-warehouses'))
        ->post(route('stock-levels.store'), $payload)
        ->assertRedirect(route('inventory-warehouses'));

    $batch = DB::table('erp_stock_batches')->where('lot_no', 'FERT-LOT-100')->first();

    expect($batch)->not->toBeNull();
    $this->assertDatabaseHas('erp_stock_batches', [
        'id' => $batch->id,
        'commodity_id' => $context['commodityId'],
        'supplier_name' => 'Test Supplier',
        'received_at' => '2026-12-01',
        'expires_on' => '2027-06-01',
    ]);
    $this->assertDatabaseHas('erp_stock_levels', [
        'depot_id' => $context['depotId'],
        'batch_id' => $batch->id,
        'commodity_id' => $context['commodityId'],
        'on_hand_qty' => 200.5,
        'capacity_qty' => 500,
        'reorder_point' => 20,
        'status' => 'optimal',
    ]);
    $this->assertDatabaseHas('erp_audit_events', [
        'user_id' => $inventoryStaff->id,
        'action' => 'received',
        'module' => 'inventory',
        'target_type' => 'erp_stock_level',
    ]);

    $this->get(route('inventory-warehouses'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('inventory-warehouses')
            ->where('stockRecords.0.category', 'fertilizer')
            ->where('stockRecords.0.unit', 'kg')
            ->where('stockRecords.0.received_at', '2026-12-01')
            ->where('stockRecords.0.expires_on', '2027-06-01')
            ->where('inventoryMetrics.stockOnHand', 0));
});

it('rejects a receipt expiry date before the received date without creating stock', function () {
    $this->travelTo('2026-12-08 12:00:00');
    $context = createInventoryReceiptContext();
    $inventoryStaff = User::factory()->create(['role' => 'inventory_staff']);

    $this->actingAs($inventoryStaff)
        ->from(route('inventory-warehouses'))
        ->post(route('stock-levels.store'), inventoryReceiptPayload($context, [
            'received_at' => '2026-12-05',
            'expires_on' => '2026-12-04',
        ]))
        ->assertRedirect(route('inventory-warehouses'))
        ->assertSessionHasErrors('expires_on');

    $this->assertDatabaseCount('erp_stock_batches', 0);
    $this->assertDatabaseCount('erp_stock_levels', 0);
    $this->assertDatabaseCount('erp_audit_events', 0);
});

it('rejects a receipt quantity greater than its declared batch capacity', function () {
    $this->travelTo('2026-12-08 12:00:00');
    $context = createInventoryReceiptContext();
    $inventoryStaff = User::factory()->create(['role' => 'inventory_staff']);

    $this->actingAs($inventoryStaff)
        ->from(route('inventory-warehouses'))
        ->post(route('stock-levels.store'), inventoryReceiptPayload($context, [
            'on_hand_qty' => 200,
            'capacity_qty' => 100,
        ]))
        ->assertRedirect(route('inventory-warehouses'))
        ->assertSessionHasErrors('capacity_qty');

    $this->assertDatabaseCount('erp_stock_batches', 0);
    $this->assertDatabaseCount('erp_stock_levels', 0);
    $this->assertDatabaseCount('erp_audit_events', 0);
});

it('prevents sales staff from recording a stock receipt', function () {
    $context = createInventoryReceiptContext();
    $salesStaff = User::factory()->create(['role' => 'sales_staff']);

    $this->actingAs($salesStaff)
        ->post(route('stock-levels.store'), inventoryReceiptPayload($context))
        ->assertForbidden();

    $this->assertDatabaseCount('erp_stock_batches', 0);
    $this->assertDatabaseCount('erp_stock_levels', 0);
});
