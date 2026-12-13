<?php

use App\Models\User;
use Database\Seeders\ErpSampleDataSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

it('shows live SQLite data on the farmer management dashboard', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'subsidy']));

    $this->get(route('farmer-management-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('role-dashboard')
            ->where('role', 'subsidy')
            ->where('metrics.0.value', 10)
            ->has('records', 8)
            ->where('roleCharts.categoryTitle', 'Farmer verification status')
            ->has('roleCharts.categoryBreakdown')
            ->has('roleCharts.activityBreakdown'));

    $this->actingAs(User::factory()->create(['role' => 'executive']))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('overviewMetrics.registeredFarmers', 10)
            ->has('inventorySummary', 3)
            ->has('zoneFulfillment'));

    $this->actingAs(User::factory()->create(['role' => 'inventory']))
        ->get(route('inventory-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('role-dashboard')
            ->where('role', 'inventory')
            ->where('inventoryCharts.statusBreakdown.0.status', 'optimal')
            ->where('inventoryCharts.statusBreakdown.0.count', 11)
            ->has('inventoryCharts.commodityOnHand', 6)
            ->has('inventoryCharts.depotUtilization', 6)
            ->where('inventoryCharts.depotUtilization.0.name', 'Operations Depot 4')
            ->where('inventoryCharts.depotUtilization.0.onHand', 1675)
            ->where('inventoryCharts.depotUtilization.0.utilization', 16.8)
            ->has('inventoryCharts.replenishmentWatchlist', 5)
            ->where('inventoryCharts.replenishmentWatchlist.0.name', 'Fertilizer Product 1')
            ->where('inventoryCharts.replenishmentWatchlist.0.runwayDays', 20));

    $this->actingAs(User::factory()->create(['role' => 'sales']))
        ->get(route('sales-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('role', 'sales')
            ->where('roleCharts.categoryTitle', 'Contract pipeline')
            ->has('roleCharts.categoryBreakdown')
            ->has('roleCharts.activityBreakdown', 6));

    $this->actingAs(User::factory()->create(['role' => 'finance']))
        ->get(route('finance-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('role', 'finance')
            ->where('roleCharts.activityUnit', '$')
            ->has('roleCharts.activityBreakdown', 6));

    $this->actingAs(User::factory()->create(['role' => 'hr']))
        ->get(route('hr-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('role', 'hr')
            ->where('roleCharts.categoryTitle', 'Workforce status')
            ->has('roleCharts.categoryBreakdown')
            ->has('roleCharts.activityBreakdown'));

    $this->actingAs(User::factory()->create(['role' => 'inventory']))
        ->get(route('inventory-warehouses'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('inventory-warehouses')
            ->has('depotUtilization', 10)
            ->where('depotUtilization.0.on_hand_quantity', 1300)
            ->has('recentInventoryEvents')
            ->where('latestReconciliation', null));
});

it('shows a dedicated field operations dashboard for field staff', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'field_operations']));

    $this->get(route('field-operations-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('role-dashboard')
            ->where('role', 'field_operations')
            ->has('dashboardData.customMetrics', 4)
            ->has('dashboardData.alerts')
            ->where('roleCharts.categoryTitle', 'Field activity status'));
});

it('sends field operations staff to their personal assignment screen', function () {
    $this->actingAs(User::factory()->create(['role' => 'field_operations_staff']));

    $this->get(route('field-operations-dashboard'))
        ->assertRedirect(route('field-activities.index', absolute: false));
});

it('renders every subsidy workspace link including field activities', function () {
    $user = User::factory()->create(['role' => 'subsidy']);

    foreach ([
        ['farmer-management-dashboard', 'role-dashboard'],
        ['farmer-registry', 'farmer-registry'],
        ['subsidy-allocations', 'subsidy-allocations'],
        ['disbursement-records', 'disbursement-records'],
        ['field-activities.index', 'field-activities'],
        ['employee-requests', 'employee-requests'],
        ['hr-settings', 'hr-settings'],
    ] as [$routeName, $component]) {
        $response = $this->actingAs($user)->get(route($routeName));

        $this->assertSame(200, $response->status(), "Workspace route {$routeName} returned {$response->status()}: ".$response->getContent());
        $response->assertInertia(fn (Assert $page) => $page->component($component));
    }
});

it('allows subsidy staff to schedule field activities', function () {
    $farmerId = DB::table('erp_farmers')->insertGetId([
        'national_id' => 'FIELD-FARMER-001',
        'full_name' => 'Field Activity Farmer',
    ]);

    $this->actingAs(User::factory()->create(['role' => 'subsidy']))
        ->from(route('field-activities.index'))
        ->post(route('field-activities.store'), [
            'farmer_id' => $farmerId,
            'activity_type' => 'farmer_verification',
            'scheduled_at' => '2026-12-08 09:00:00',
        ])
        ->assertRedirect(route('field-activities.index'))
        ->assertSessionHas('success', 'Field activity scheduled successfully.');

    $this->assertDatabaseHas('erp_field_activities', [
        'farmer_id' => $farmerId,
        'activity_type' => 'farmer_verification',
        'status' => 'pending',
    ]);
});

it('lets field staff request and receive review of completed activity edits', function () {
    $fieldUser = User::factory()->create(['role' => 'field_operations_staff']);
    $subsidyUser = User::factory()->create(['role' => 'subsidy']);
    $farmerId = DB::table('erp_farmers')->insertGetId([
        'national_id' => 'FIELD-FARMER-002',
        'full_name' => 'Inspection Farmer',
    ]);
    $employeeId = DB::table('erp_employees')->insertGetId([
        'user_id' => $fieldUser->id,
        'employee_code' => 'FIELD-EMP-001',
        'department' => 'Field Operations',
        'position' => 'Field Officer',
        'is_active' => true,
    ]);
    $activityId = DB::table('erp_field_activities')->insertGetId([
        'farmer_id' => $farmerId,
        'assigned_employee_id' => $employeeId,
        'activity_type' => 'farm_inspection',
        'status' => 'completed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($fieldUser)
        ->from(route('field-activities.index'))
        ->post(route('field-activities.edit-request', $activityId), [
            'inspection_notes' => 'Updated inspection notes',
            'result' => 'Healthy crop',
            'season_progress' => 80,
        ])
        ->assertRedirect(route('field-activities.index'));

    $editRequestId = DB::table('erp_field_activity_edit_requests')
        ->where('activity_id', $activityId)
        ->value('id');

    $this->actingAs($subsidyUser)
        ->from(route('field-activities.index'))
        ->patch(route('field-activities.edit-request.review', $editRequestId), [
            'status' => 'approved',
            'review_notes' => 'Approved after review',
        ])
        ->assertRedirect(route('field-activities.index'));

    $this->assertDatabaseHas('erp_field_activity_edit_requests', [
        'id' => $editRequestId,
        'status' => 'approved',
        'reviewed_by' => $subsidyUser->id,
    ]);
    $this->assertDatabaseHas('erp_field_activities', [
        'id' => $activityId,
        'inspection_notes' => 'Updated inspection notes',
        'result' => 'Healthy crop',
        'season_progress' => 80,
    ]);

    $this->actingAs($fieldUser)
        ->from(route('field-activities.index'))
        ->patch(route('field-activities.update', $activityId), [
            'status' => 'completed',
            'inspection_notes' => 'Final inspection notes',
            'result' => 'Ready for next stage',
            'season_progress' => 85,
            'lot_title' => 'North field',
            'crop_type' => 'Rice',
            'farm_area_hectares' => 4.25,
            'farm_latitude' => 14.5995,
            'farm_longitude' => 120.9842,
        ])
        ->assertRedirect(route('field-activities.index'));

    $this->assertDatabaseHas('erp_field_activities', [
        'id' => $activityId,
        'status' => 'completed',
        'inspection_notes' => 'Final inspection notes',
        'result' => 'Ready for next stage',
        'season_progress' => 85,
        'lot_title' => 'North field',
        'crop_type' => 'Rice',
        'farm_area_hectares' => 4.25,
    ]);
});

it('limits field employees to their own assignment window and blocks assignment creation', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $fieldUser = User::factory()->create(['role' => 'field_operations_staff']);
    $otherUser = User::factory()->create(['role' => 'field_operations']);
    $fieldEmployeeId = DB::table('erp_employees')->insertGetId([
        'user_id' => $fieldUser->id,
        'employee_code' => 'EMP-FIELD-001',
        'department' => 'Field Operations',
        'position' => 'Field Operations Officer',
        'is_active' => true,
    ]);
    $otherEmployeeId = DB::table('erp_employees')->insertGetId([
        'user_id' => $otherUser->id,
        'employee_code' => 'EMP-FIELD-002',
        'department' => 'Field Operations',
        'position' => 'Field Verification Staff',
        'is_active' => true,
    ]);
    $farmerId = DB::table('erp_farmers')->value('id');
    DB::table('erp_field_activities')->insert([
        ['farmer_id' => $farmerId, 'assigned_employee_id' => $fieldEmployeeId, 'activity_type' => 'field_visit', 'scheduled_at' => now()->addDay(), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
        ['farmer_id' => $farmerId, 'assigned_employee_id' => $otherEmployeeId, 'activity_type' => 'farm_inspection', 'scheduled_at' => now()->addDay(), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->actingAs($fieldUser)
        ->get(route('field-activities.index', ['period' => 'month']))
        ->assertInertia(fn (Assert $page) => $page->where('canManageAssignments', false)->has('activities', 1));

    $this->post(route('field-activities.store'), [
        'farmer_id' => $farmerId,
        'activity_type' => 'field_visit',
    ])->assertForbidden();
});

it('allows subsidy staff to view and create field assignments', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $subsidyUser = User::factory()->create(['role' => 'subsidy_staff']);
    $farmerId = DB::table('erp_farmers')->value('id');

    $this->actingAs($subsidyUser)
        ->post(route('field-activities.store'), [
            'farmer_id' => $farmerId,
            'activity_type' => 'farmer_verification',
            'scheduled_at' => now()->addDay()->toDateTimeString(),
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Field activity scheduled successfully.');

    $this->assertDatabaseHas('erp_field_activities', [
        'farmer_id' => $farmerId,
        'activity_type' => 'farmer_verification',
        'status' => 'pending',
    ]);
});

it('shows monthly inventory activity from recorded audit history', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->travelTo('2026-10-08 11:15:00');
    $this->actingAs(User::factory()->create(['role' => 'inventory']));

    DB::table('erp_audit_events')->insert([
        [
            'action' => 'transferred',
            'module' => 'inventory',
            'target_type' => 'erp_stock_transfer',
            'target_id' => '1',
            'payload' => json_encode(['quantity' => 125], JSON_THROW_ON_ERROR),
            'created_at' => '2026-10-02 10:00:00',
            'updated_at' => '2026-10-02 10:00:00',
        ],
        [
            'action' => 'reconciled',
            'module' => 'inventory',
            'target_type' => 'erp_stock_level',
            'target_id' => '1',
            'payload' => json_encode(['variance_qty' => -20], JSON_THROW_ON_ERROR),
            'created_at' => '2026-10-03 10:00:00',
            'updated_at' => '2026-10-03 10:00:00',
        ],
        [
            'action' => 'transferred',
            'module' => 'inventory',
            'target_type' => 'erp_stock_transfer',
            'target_id' => '2',
            'payload' => json_encode(['quantity' => 300], JSON_THROW_ON_ERROR),
            'created_at' => '2026-09-02 10:00:00',
            'updated_at' => '2026-09-02 10:00:00',
        ],
    ]);

    $this->get(route('inventory-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('role-dashboard')
            ->has('inventoryCharts.monthlyInventoryActivity', 6)
            ->where('inventoryCharts.monthlyInventoryActivity.4.month', '2026-09')
            ->where('inventoryCharts.monthlyInventoryActivity.4.transfers', 300)
            ->where('inventoryCharts.monthlyInventoryActivity.5.month', '2026-10')
            ->where('inventoryCharts.monthlyInventoryActivity.5.transfers', 125)
            ->where('inventoryCharts.monthlyInventoryActivity.5.reconciliationVariance', -20));
});

it('creates updates and deletes farmers in SQLite with audit records', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'subsidy']));
    $zoneId = DB::table('erp_zones')->value('id');

    $this->post(route('farmers.store'), [
        'national_id' => 'TEST-FARMER-001',
        'full_name' => 'Test Farmer',
        'phone' => '555-0101',
        'zone_id' => $zoneId,
        'status' => 'pending_verification',
        'biometric_verified' => false,
    ])->assertRedirect(route('farmer-registry'));

    $farmerId = DB::table('erp_farmers')->where('national_id', 'TEST-FARMER-001')->value('id');
    $this->assertDatabaseHas('erp_farmers', ['id' => $farmerId, 'full_name' => 'Test Farmer']);
    $this->assertDatabaseHas('erp_audit_events', [
        'action' => 'created',
        'module' => 'farmers',
        'target_type' => 'erp_farmer',
        'target_id' => (string) $farmerId,
    ]);

    $this->put(route('farmers.update', $farmerId), [
        'national_id' => 'TEST-FARMER-001',
        'full_name' => 'Updated Farmer',
        'phone' => '555-0102',
        'zone_id' => $zoneId,
        'status' => 'verified',
        'biometric_verified' => true,
    ])->assertRedirect(route('farmer-registry'));

    $this->assertDatabaseHas('erp_farmers', ['id' => $farmerId, 'full_name' => 'Updated Farmer', 'status' => 'verified']);
    $this->assertDatabaseHas('erp_audit_events', [
        'action' => 'updated',
        'module' => 'farmers',
        'target_type' => 'erp_farmer',
        'target_id' => (string) $farmerId,
    ]);

    $this->delete(route('farmers.destroy', $farmerId))->assertRedirect(route('farmer-registry'));
    $this->assertDatabaseMissing('erp_farmers', ['id' => $farmerId]);
    $this->assertDatabaseHas('erp_audit_events', [
        'action' => 'deleted',
        'module' => 'farmers',
        'target_type' => 'erp_farmer',
        'target_id' => (string) $farmerId,
    ]);
});

it('creates updates and deletes inventory stock levels in SQLite', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'inventory']));
    $commodityId = DB::table('erp_commodities')->value('id');
    $depotId = DB::table('erp_depots')->value('id');
    $batchId = DB::table('erp_stock_batches')->insertGetId([
        'lot_number' => 'TEST-STOCK-BATCH',
        'commodity_id' => $commodityId,
        'supplier_name' => 'Test supplier',
        'received_at' => now(),
        'quality_notes' => 'Feature test',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->post(route('stock-levels.store'), [
        'depot_id' => $depotId,
        'batch_id' => $batchId,
        'commodity_id' => $commodityId,
        'on_hand_quantity' => 100,
        'capacity_quantity' => 200,
        'reorder_threshold' => 25,
        'runway_days' => 30,
        'status' => 'optimal',
    ])->assertRedirect(route('inventory-warehouses'));

    $stockId = DB::table('erp_stock_levels')->where('batch_id', $batchId)->value('id');
    $this->assertDatabaseHas('erp_stock_levels', ['id' => $stockId, 'on_hand_quantity' => 100]);
    $this->assertDatabaseHas('erp_audit_events', ['action' => 'created', 'module' => 'inventory', 'target_id' => (string) $stockId]);

    $this->put(route('stock-levels.update', $stockId), [
        'depot_id' => $depotId,
        'batch_id' => $batchId,
        'commodity_id' => $commodityId,
        'on_hand_quantity' => 80,
        'capacity_quantity' => 200,
        'reorder_threshold' => 25,
        'runway_days' => 20,
        'status' => 'reorder_due',
    ])->assertRedirect(route('inventory-warehouses'));

    $this->assertDatabaseHas('erp_stock_levels', ['id' => $stockId, 'on_hand_quantity' => 80, 'status' => 'reorder_due']);
    $this->delete(route('stock-levels.destroy', $stockId))->assertRedirect(route('inventory-warehouses'));
    $this->assertDatabaseMissing('erp_stock_levels', ['id' => $stockId]);
});

it('transfers inventory between depots without losing stock and records the movement', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'inventory']));
    $source = DB::table('erp_stock_levels')->orderBy('id')->first();
    $destinationDepotId = DB::table('erp_depots')->where('id', '!=', $source->depot_id)->value('id');
    $totalBefore = (float) DB::table('erp_stock_levels')->sum('on_hand_quantity');

    $this->post(route('stock-transfers.store'), [
        'source_stock_level_id' => $source->id,
        'destination_depot_id' => $destinationDepotId,
        'quantity' => 25,
    ])->assertRedirect(route('inventory-warehouses'));

    $this->assertDatabaseHas('erp_stock_levels', ['id' => $source->id, 'on_hand_quantity' => (float) $source->on_hand_quantity - 25]);
    $this->assertDatabaseHas('erp_stock_levels', [
        'depot_id' => $destinationDepotId,
        'batch_id' => $source->batch_id,
        'on_hand_quantity' => 25,
    ]);
    expect((float) DB::table('erp_stock_levels')->sum('on_hand_quantity'))->toBe($totalBefore);
    $this->assertDatabaseHas('erp_audit_events', [
        'action' => 'transferred',
        'module' => 'inventory',
        'target_type' => 'erp_stock_transfer',
    ]);
});

it('rejects inventory transfers that exceed available stock without changing either depot', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'inventory']));
    $source = DB::table('erp_stock_levels')->orderBy('id')->first();
    $destinationDepotId = DB::table('erp_depots')->where('id', '!=', $source->depot_id)->value('id');

    $this->from(route('inventory-warehouses'))
        ->post(route('stock-transfers.store'), [
            'source_stock_level_id' => $source->id,
            'destination_depot_id' => $destinationDepotId,
            'quantity' => (float) $source->on_hand_quantity + 1,
        ])
        ->assertSessionHasErrors('quantity');

    $this->assertDatabaseHas('erp_stock_levels', ['id' => $source->id, 'on_hand_quantity' => $source->on_hand_quantity]);
    $this->assertDatabaseMissing('erp_stock_levels', ['depot_id' => $destinationDepotId, 'batch_id' => $source->batch_id]);
});

it('reconciles counted inventory quantities and records the variance', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'inventory']));
    $stock = DB::table('erp_stock_levels')->orderBy('id')->first();

    $this->post(route('stock-reconciliations.store'), [
        'stock_level_id' => $stock->id,
        'counted_qty' => 1000,
        'reason' => 'Physical count after depot inspection',
    ])->assertRedirect(route('inventory-warehouses'));

    $this->assertDatabaseHas('erp_stock_levels', ['id' => $stock->id, 'on_hand_quantity' => 1000, 'status' => 'optimal']);
    $this->assertDatabaseHas('erp_audit_events', [
        'action' => 'reconciled',
        'module' => 'inventory',
        'target_type' => 'erp_stock_level',
        'target_id' => (string) $stock->id,
    ]);
});

it('creates updates and deletes trade contracts in SQLite', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'sales']));
    $commodityId = DB::table('erp_commodities')->value('id');

    $payload = [
        'contract_ref' => 'TEST-CONTRACT-001',
        'commodity_id' => $commodityId,
        'contract_type' => 'domestic',
        'status' => 'draft',
        'volume_quantity' => 100,
        'price_per_unit' => 250,
        'counterparty' => 'Test buyer',
    ];

    $this->post(route('trade-contracts.store'), $payload)->assertRedirect(route('sales-commodities'));
    $contractId = DB::table('erp_trade_contracts')->where('contract_ref', 'TEST-CONTRACT-001')->value('id');
    $this->assertDatabaseHas('erp_trade_contracts', ['id' => $contractId, 'counterparty' => 'Test buyer']);
    $this->assertDatabaseHas('erp_audit_events', ['action' => 'created', 'module' => 'sales', 'target_id' => (string) $contractId]);

    $payload['status'] = 'active';
    $payload['volume_quantity'] = 90;
    $this->put(route('trade-contracts.update', $contractId), $payload)->assertRedirect(route('sales-commodities'));
    $this->assertDatabaseHas('erp_trade_contracts', ['id' => $contractId, 'status' => 'active', 'volume_quantity' => 90]);

    $this->delete(route('trade-contracts.destroy', $contractId))->assertRedirect(route('sales-commodities'));
    $this->assertDatabaseMissing('erp_trade_contracts', ['id' => $contractId]);
});

it('creates updates and deletes employee assignments in SQLite', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $manager = User::factory()->create(['role' => 'hr']);
    $employeeUser = User::factory()->create();
    $this->actingAs($manager);

    $payload = [
        'user_id' => $employeeUser->id,
        'employee_code' => 'TEST-EMP-001',
        'department' => 'Operations',
        'position' => 'Field coordinator',
        'zone_id' => DB::table('erp_zones')->value('id'),
        'depot_id' => DB::table('erp_depots')->value('id'),
        'is_active' => true,
    ];

    $this->post(route('employees.store'), $payload)->assertRedirect(route('hr-workforce'));
    $employeeId = DB::table('erp_employees')->where('employee_code', 'TEST-EMP-001')->value('id');
    $this->assertDatabaseHas('erp_employees', ['id' => $employeeId, 'position' => 'Field coordinator']);
    $this->assertDatabaseHas('erp_audit_events', ['action' => 'created', 'module' => 'hr', 'target_id' => (string) $employeeId]);

    $payload['position'] = 'Regional coordinator';
    $this->put(route('employees.update', $employeeId), $payload)->assertRedirect(route('hr-workforce'));
    $this->assertDatabaseHas('erp_employees', ['id' => $employeeId, 'position' => 'Regional coordinator']);

    $this->delete(route('employees.destroy', $employeeId))->assertRedirect(route('hr-workforce'));
    $this->assertDatabaseMissing('erp_employees', ['id' => $employeeId]);
});

it('creates updates and deletes farmer quotas while enforcing distribution limits', function () {
    DB::table('erp_roles')->where('code', 'manager')->delete();
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'subsidy']));
    $farmerId = DB::table('erp_farmers')->orderBy('id')->value('id');
    $cycleId = DB::table('erp_subsidy_cycles')->value('id');
    $commodityId = DB::table('erp_commodities')->where('category', 'fertilizer')->orderByDesc('id')->value('id');

    $payload = [
        'farmer_id' => $farmerId,
        'subsidy_cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_quantity' => 80,
        'disbursed_quantity' => 20,
        'status' => 'pending',
    ];

    $this->post(route('farmer-quotas.store'), $payload)->assertRedirect(route('farmer-registry'));
    $quotaId = DB::table('erp_farmer_quotas')->where('farmer_id', $farmerId)->where('commodity_id', $commodityId)->value('id');
    $this->assertDatabaseHas('erp_farmer_quotas', ['id' => $quotaId, 'allocated_quantity' => 80, 'disbursed_quantity' => 20, 'status' => 'pending']);
    $this->assertDatabaseHas('erp_audit_events', ['action' => 'created', 'module' => 'subsidy', 'target_id' => (string) $quotaId]);

    $payload['allocated_quantity'] = 120;
    $payload['disbursed_quantity'] = 40;
    $payload['status'] = 'approved';
    $this->put(route('farmer-quotas.update', $quotaId), $payload)->assertRedirect(route('farmer-registry'));
    $this->assertDatabaseHas('erp_farmer_quotas', ['id' => $quotaId, 'allocated_quantity' => 120, 'disbursed_quantity' => 40, 'status' => 'approved']);

    $payload['disbursed_quantity'] = 121;
    $this->from(route('farmer-registry'))
        ->put(route('farmer-quotas.update', $quotaId), $payload)
        ->assertSessionHasErrors(['disbursed_quantity' => 'Disbursed quantity cannot exceed the allocated quantity.']);
    $this->assertDatabaseHas('erp_farmer_quotas', ['id' => $quotaId, 'allocated_quantity' => 120, 'disbursed_quantity' => 40]);

    $this->delete(route('farmer-quotas.destroy', $quotaId))->assertRedirect(route('farmer-registry'));
    $this->assertDatabaseMissing('erp_farmer_quotas', ['id' => $quotaId]);
});

it('allows subsidy staff to select and allocate commodities outside fertilizer', function () {
    DB::table('erp_roles')->where('code', 'manager')->delete();
    $this->seed(ErpSampleDataSeeder::class);
    $user = User::factory()->create(['role' => 'subsidy']);
    $farmerId = DB::table('erp_farmers')->orderBy('id')->value('id');
    $cycleId = DB::table('erp_subsidy_cycles')->value('id');
    $commodityId = DB::table('erp_commodities')->insertGetId([
        'sku' => 'SEED-QUOTA-001',
        'name' => 'Vegetable Seeds',
        'category' => 'seeds',
        'grade' => null,
        'unit' => 'MT',
        'is_hazardous' => false,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('farmer-registry'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotaCommodities', fn ($commodities): bool => $commodities->contains('id', $commodityId)));

    $this->post(route('farmer-quotas.store'), [
        'farmer_id' => $farmerId,
        'subsidy_cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_quantity' => 25,
        'disbursed_quantity' => 0,
        'status' => 'pending',
    ])->assertRedirect(route('farmer-registry'));

    $this->assertDatabaseHas('erp_farmer_quotas', [
        'farmer_id' => $farmerId,
        'subsidy_cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_quantity' => 25,
        'disbursed_quantity' => 0,
        'status' => 'pending',
    ]);
});

it('creates farmer quotas with legacy ERP columns and commodities without an active flag', function () {
    DB::table('erp_roles')->where('code', 'manager')->delete();
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'subsidy']));

    Schema::table('erp_farmer_quotas', function (Blueprint $table): void {
        $table->renameColumn('subsidy_cycle_id', 'cycle_id');
        $table->renameColumn('allocated_quantity', 'allocated_qty');
        $table->renameColumn('disbursed_quantity', 'disbursed_qty');
    });
    Schema::table('erp_commodities', function (Blueprint $table): void {
        $table->dropColumn('is_active');
    });

    $farmerId = DB::table('erp_farmers')->orderBy('id')->value('id');
    $cycleId = DB::table('erp_subsidy_cycles')->value('id');
    $commodityId = DB::table('erp_commodities')->where('category', 'fertilizer')->orderByDesc('id')->value('id');
    $payload = [
        'farmer_id' => $farmerId,
        'subsidy_cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_quantity' => 75,
        'disbursed_quantity' => 15,
        'status' => 'pending',
    ];

    $this->post(route('farmer-quotas.store'), $payload)->assertRedirect(route('farmer-registry'));

    $this->assertDatabaseHas('erp_farmer_quotas', [
        'farmer_id' => $farmerId,
        'cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_qty' => 75,
        'disbursed_qty' => 15,
        'status' => 'pending',
    ]);

    $this->get(route('farmer-registry'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('quotaLedger.0.status', 'pending'));
});

it('creates updates and safely deletes commodities in SQLite', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'sales']));
    $payload = [
        'sku' => 'TEST-COMMODITY-001',
        'name' => 'Test soil enhancer',
        'category' => 'sugar_product',
        'grade' => 'Organic',
        'unit' => 'MT',
        'is_hazardous' => false,
    ];

    $this->post(route('commodities.store'), $payload)->assertRedirect(route('sales-commodities'));
    $commodityId = DB::table('erp_commodities')->where('sku', 'TEST-COMMODITY-001')->value('id');
    $this->assertDatabaseHas('erp_commodities', ['id' => $commodityId, 'name' => 'Test soil enhancer']);
    $this->assertDatabaseHas('erp_audit_events', ['action' => 'created', 'module' => 'commodities', 'target_id' => (string) $commodityId]);

    $payload['name'] = 'Updated soil enhancer';
    $this->put(route('commodities.update', $commodityId), $payload)->assertRedirect(route('sales-commodities'));
    $this->assertDatabaseHas('erp_commodities', ['id' => $commodityId, 'name' => 'Updated soil enhancer']);

    $this->delete(route('commodities.destroy', $commodityId))->assertRedirect(route('sales-commodities'));
    $this->assertDatabaseMissing('erp_commodities', ['id' => $commodityId]);

    $usedCommodityId = DB::table('erp_commodities')->value('id');
    $this->from(route('sales-commodities'))
        ->delete(route('commodities.destroy', $usedCommodityId))
        ->assertSessionHasErrors(['commodity' => 'This commodity is already used in stock, quotas, or trade contracts and cannot be deleted.']);
    $this->assertDatabaseHas('erp_commodities', ['id' => $usedCommodityId]);
});

it('opens time-limited subsidy offerings without assigning them to farmers', function () {
    DB::table('erp_roles')->where('code', 'manager')->delete();
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'subsidy']));

    $payload = [
        'name' => 'Sugarcane Fertilizer Support',
        'fiscal_period' => '2026 Sugarcane Season',
        'commodity_id' => DB::table('erp_commodities')->where('category', 'fertilizer')->value('id'),
        'starts_on' => '2026-06-01',
        'ends_on' => '2026-07-15',
        'available_qty' => 500,
        'status' => 'open',
    ];
    $commodityName = DB::table('erp_commodities')->where('id', $payload['commodity_id'])->value('name');

    $this->post(route('subsidy-allocations.store'), $payload)->assertRedirect(route('subsidy-allocations'));
    $offeringId = DB::table('erp_subsidy_cycles')->where('name', $payload['name'])->value('id');

    $this->assertDatabaseHas('erp_subsidy_cycles', [
        'id' => $offeringId,
        'commodity_id' => $payload['commodity_id'],
        'available_qty' => 500,
        'status' => 'open',
    ]);
    $this->assertDatabaseMissing('erp_farmer_quotas', ['subsidy_cycle_id' => $offeringId]);

    $this->get(route('subsidy-allocations'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('subsidy-allocations')
            ->where('allocations.0.name', $payload['name'])
            ->where('allocations.0.commodity_name', $commodityName));
});

it('opens and updates an offering for a non-fertilizer commodity without an active flag', function () {
    DB::table('erp_roles')->where('code', 'manager')->delete();
    $this->seed(ErpSampleDataSeeder::class);
    $user = User::factory()->create(['role' => 'subsidy']);
    Schema::table('erp_commodities', function (Blueprint $table): void {
        $table->dropColumn('is_active');
    });

    $commodityId = DB::table('erp_commodities')
        ->where('category', 'sugar_product')
        ->value('id');
    $payload = [
        'name' => 'Community Seed Support',
        'fiscal_period' => '2026 Planting Season',
        'commodity_id' => $commodityId,
        'starts_on' => '2026-12-08',
        'ends_on' => '2026-12-31',
        'available_qty' => 125,
        'status' => 'open',
    ];

    $this->actingAs($user)
        ->get(route('subsidy-allocations'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('commodities', fn ($commodities): bool => $commodities->contains('id', $commodityId)));

    $this->post(route('subsidy-allocations.store'), $payload)
        ->assertRedirect(route('subsidy-allocations'))
        ->assertSessionHas('success', 'Subsidy offering opened successfully.');
    $offeringId = DB::table('erp_subsidy_cycles')
        ->where('name', $payload['name'])
        ->value('id');

    $this->assertDatabaseHas('erp_subsidy_cycles', [
        'id' => $offeringId,
        'commodity_id' => $commodityId,
        'available_qty' => 125,
        'status' => 'open',
    ]);

    $payload['available_qty'] = 100;
    $payload['status'] = 'active';
    $this->put(route('subsidy-allocations.update', $offeringId), $payload)
        ->assertRedirect(route('subsidy-allocations'))
        ->assertSessionHas('success', 'Subsidy offering updated successfully.');

    $this->assertDatabaseHas('erp_subsidy_cycles', [
        'id' => $offeringId,
        'available_qty' => 100,
        'status' => 'active',
    ]);

    $this->get(route('subsidy-allocations'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('allocations.0.name', $payload['name'])
            ->where('allocations.0.commodity_id', $commodityId)
            ->where('allocations.0.available_qty', 100));

    $this->delete(route('subsidy-allocations.destroy', $offeringId))
        ->assertRedirect(route('subsidy-allocations'))
        ->assertSessionHas('success', 'Subsidy offering deleted successfully.');

    $this->assertDatabaseMissing('erp_subsidy_cycles', ['id' => $offeringId]);
});

it('forbids users without a sales role from changing contracts', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'subsidy']));

    $this->post(route('trade-contracts.store'), [
        'contract_ref' => 'FORBIDDEN-CONTRACT',
        'commodity_id' => DB::table('erp_commodities')->value('id'),
        'contract_type' => 'domestic',
        'status' => 'draft',
        'volume_quantity' => 10,
        'price_per_unit' => 5,
        'counterparty' => 'Not allowed',
    ])->assertForbidden();

    $this->assertDatabaseMissing('erp_trade_contracts', ['contract_ref' => 'FORBIDDEN-CONTRACT']);
});

it('rejects invalid trade contract quantities without writing data', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'sales']));

    $this->from(route('sales-commodities'))
        ->post(route('trade-contracts.store'), [
            'contract_ref' => 'INVALID-CONTRACT',
            'commodity_id' => DB::table('erp_commodities')->value('id'),
            'contract_type' => 'domestic',
            'status' => 'draft',
            'volume_quantity' => -1,
            'price_per_unit' => 5,
            'counterparty' => 'Invalid quantity',
        ])
        ->assertSessionHasErrors(['volume_quantity' => 'The volume mt field must be at least 0.']);

    $this->assertDatabaseMissing('erp_trade_contracts', ['contract_ref' => 'INVALID-CONTRACT']);
});

it('renders all primary workspace screens for their authorized roles', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $screens = [
        ['executive', 'dashboard', 'dashboard'],
        ['subsidy', 'farmer-management-dashboard', 'role-dashboard'],
        ['inventory', 'inventory-dashboard', 'role-dashboard'],
        ['sales', 'sales-dashboard', 'sales-dashboard'],
        ['finance', 'finance-dashboard', 'role-dashboard'],
        ['hr', 'hr-dashboard', 'role-dashboard'],
        ['subsidy', 'farmer-registry', 'farmer-registry'],
        ['inventory', 'inventory-warehouses', 'inventory-warehouses'],
        ['sales', 'sales-commodities', 'sales-commodities'],
        ['finance', 'finance-impact', 'finance-impact'],
        ['hr', 'hr-workforce', 'hr-workforce'],
        ['executive', 'system-admin', 'system-admin'],
        ['executive', 'system-settings', 'system-settings'],
        ['inventory', 'employee-settings', 'employee-settings'],
    ];

    foreach ($screens as [$role, $routeName, $component]) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route($routeName))
            ->assertInertia(fn (Assert $page) => $page->component($component));
    }
});

it('renders subsidy workspace pages with current or legacy ERP column names', function () {
    $commodityId = DB::table('erp_commodities')->insertGetId([
        'sku' => 'LEGACY-FERT-001',
        'name' => 'Legacy Urea',
        'category' => 'fertilizer',
        'grade' => 'Urea',
        'unit' => 'MT',
    ]);
    $farmerId = DB::table('erp_farmers')->insertGetId([
        'national_id' => 'LEGACY-FARMER-001',
        'full_name' => 'Legacy Farmer',
    ]);
    $cycleId = DB::table('erp_subsidy_cycles')->insertGetId([
        'name' => 'Legacy Subsidy Cycle',
        'commodity_id' => $commodityId,
        'available_qty' => 100,
        'fiscal_period' => '2026',
        'status' => 'open',
    ]);
    DB::table('erp_farmer_quotas')->insert([
        'farmer_id' => $farmerId,
        'subsidy_cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_quantity' => 190,
        'disbursed_quantity' => 0,
    ]);

    $user = User::factory()->create(['role' => 'subsidy']);
    $this->actingAs($user)
        ->get(route('farmer-registry'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('farmer-registry')
            ->where('quotaLedger.0.allocated_quantity', 190)
            ->where('quotaLedger.0.disbursed_quantity', 0));

    $this->get(route('subsidy-allocations'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('subsidy-allocations')
            ->where('allocations.0.commodity_id', $commodityId)
            ->where('allocations.0.available_qty', 100)
            ->where('allocations.0.commodity_name', 'Legacy Urea'));

    $this->get(route('disbursement-records'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('disbursement-records')
            ->where('allocations.0.allocated_quantity', 190)
            ->where('allocations.0.disbursed_quantity', 0));

    $this->get(route('farmer-management-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('role-dashboard')
            ->where('dashboardData.allocations.0.allocated_qty', 190)
            ->where('dashboardData.allocations.0.remaining_qty', 190));

    DB::table('erp_farmer_quotas')->delete();
    Schema::table('erp_farmer_quotas', function (Blueprint $table): void {
        $table->renameColumn('subsidy_cycle_id', 'cycle_id');
        $table->renameColumn('allocated_quantity', 'allocated_qty');
        $table->renameColumn('disbursed_quantity', 'disbursed_qty');
    });
    Schema::table('erp_zones', function (Blueprint $table): void {
        $table->renameColumn('zone_number', 'zone_no');
    });
    Schema::table('erp_subsidy_cycles', function (Blueprint $table): void {
        $table->dropConstrainedForeignId('commodity_id');
        $table->dropColumn('available_qty');
    });
    DB::table('erp_farmer_quotas')->insert([
        'farmer_id' => $farmerId,
        'cycle_id' => $cycleId,
        'commodity_id' => $commodityId,
        'allocated_qty' => 190,
        'disbursed_qty' => 0,
    ]);

    $this->actingAs($user)
        ->get(route('farmer-management-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('role-dashboard')
            ->where('role', 'subsidy')
            ->where('dashboardData.productTypes.0.category', 'fertilizer')
            ->where('dashboardData.allocations.0.allocated_qty', 190)
            ->where('dashboardData.allocations.0.remaining_qty', 190));

    $this->actingAs($user)
        ->get(route('farmer-registry'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('farmer-registry')
            ->where('quotaLedger.0.allocated_quantity', 190)
            ->where('quotaLedger.0.disbursed_quantity', 0));

    $this->get(route('subsidy-allocations'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('subsidy-allocations')
            ->where('allocations.0.commodity_id', null)
            ->where('allocations.0.available_qty', null));

    $this->get(route('disbursement-records'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('disbursement-records')
            ->where('allocations.0.allocated_quantity', 190)
            ->where('allocations.0.disbursed_quantity', 0));

    Schema::dropIfExists('erp_field_activity_edit_requests');
    Schema::dropIfExists('hr_notification_preferences');

    $this->get(route('field-activities.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('field-activities')
            ->where('editRequests', []));

    $this->get(route('hr-settings'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('hr-settings')
            ->where('notificationPreferences.leave_alerts', true));
});

it('provisions and updates accounts while synchronizing the role assigned in SQLite', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'executive']));

    $this->post(route('system-users.store'), [
        'name' => 'Provisioned User',
        'email' => 'provisioned@example.test',
        'role' => 'sales',
        'password' => 'SecurePass123',
    ])->assertRedirect(route('system-admin'));

    $userId = DB::table('users')->where('email', 'provisioned@example.test')->value('id');
    expect(Hash::check('SecurePass123', DB::table('users')->where('id', $userId)->value('password')))->toBeTrue();
    $this->assertDatabaseHas('users', ['id' => $userId, 'role' => 'sales']);
    $this->assertDatabaseHas('erp_user_roles', [
        'user_id' => $userId,
        'role_id' => DB::table('erp_roles')->where('code', 'sales')->value('id'),
    ]);

    $this->put(route('system-users.update', $userId), [
        'name' => 'Updated User',
        'email' => 'updated-user@example.test',
        'role' => 'finance',
        'password' => '',
    ])->assertRedirect(route('system-admin'));

    $this->assertDatabaseHas('users', ['id' => $userId, 'name' => 'Updated User', 'email' => 'updated-user@example.test', 'role' => 'finance']);
    $this->assertDatabaseHas('erp_user_roles', [
        'user_id' => $userId,
        'role_id' => DB::table('erp_roles')->where('code', 'finance')->value('id'),
    ]);
    $this->assertDatabaseMissing('erp_user_roles', [
        'user_id' => $userId,
        'role_id' => DB::table('erp_roles')->where('code', 'sales')->value('id'),
    ]);
    $this->assertDatabaseHas('erp_audit_events', ['module' => 'system_users', 'target_id' => (string) $userId, 'action' => 'updated']);
});

it('updates role descriptions without changing access keys', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'executive']));
    $roleId = DB::table('erp_roles')->where('code', 'sales')->value('id');

    $this->put(route('system-roles.update', $roleId), [
        'name' => 'Commercial Sales',
        'description' => 'Updated sales role description.',
    ])->assertRedirect(route('system-admin'));
    $this->assertDatabaseHas('erp_roles', [
        'id' => $roleId,
        'code' => 'sales',
        'name' => 'Commercial Sales',
        'description' => 'Updated sales role description.',
    ]);
    $this->assertDatabaseHas('erp_audit_events', ['module' => 'system_roles', 'target_id' => (string) $roleId, 'action' => 'updated']);
});

it('prevents an administrator from removing their own administrator role', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $administrator = User::factory()->create(['role' => 'executive']);
    $this->actingAs($administrator);

    $this->from(route('system-admin'))
        ->put(route('system-users.update', $administrator->id), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'role' => 'inventory',
            'password' => '',
        ])
        ->assertSessionHasErrors(['role' => 'Your own account must retain an administrator role.']);

    $this->assertDatabaseHas('users', ['id' => $administrator->id, 'role' => 'executive']);
});

it('exports system configuration and security audit data for administrators', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'executive']));

    $this->get(route('system-settings.export'))->assertDownload('system-configuration.json');
    $this->get(route('system-admin.audit-export'))->assertDownload('security-audit.csv');
});

it('shares relevant unread activity notifications with the authorized workspace dashboard and persists read state per user', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $inventoryUser = User::factory()->create(['role' => 'inventory']);
    $otherInventoryUser = User::factory()->create(['role' => 'inventory']);
    $eventId = DB::table('erp_audit_events')->insertGetId([
        'user_id' => $inventoryUser->id,
        'action' => 'updated',
        'module' => 'inventory',
        'target_type' => 'erp_stock_level',
        'target_id' => '25',
        'payload' => json_encode(['batch_id' => 25], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($inventoryUser)
        ->get(route('inventory-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unreadCount', 1)
            ->where('notifications.items.0.title', 'Inventory updated')
            ->where('notifications.items.0.href', route('inventory-dashboard'))
            ->where('notifications.items.0.isRead', false));

    $this->post(route('notifications.read', $eventId))->assertRedirect();
    $this->assertDatabaseHas('erp_notification_reads', ['user_id' => $inventoryUser->id, 'audit_event_id' => $eventId]);
    $this->assertDatabaseMissing('erp_notification_reads', ['user_id' => $otherInventoryUser->id, 'audit_event_id' => $eventId]);

    $this->get(route('inventory-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unreadCount', 0)
            ->where('notifications.items.0.isRead', true));
});

it('hides notifications outside the signed-in role and prevents marking them read', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $eventId = DB::table('erp_audit_events')->insertGetId([
        'action' => 'created',
        'module' => 'inventory',
        'target_type' => 'erp_stock_level',
        'target_id' => '80',
        'payload' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $subsidyUser = User::factory()->create(['role' => 'subsidy']);
    $this->actingAs($subsidyUser);

    $this->get(route('farmer-management-dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unreadCount', 0)
            ->has('notifications.items', 0));

    $this->post(route('notifications.read', $eventId))->assertNotFound();
    $this->assertDatabaseMissing('erp_notification_reads', ['user_id' => $subsidyUser->id, 'audit_event_id' => $eventId]);
});

it('marks only the signed-in user’s visible dashboard notifications as read in bulk', function () {
    $this->seed(ErpSampleDataSeeder::class);
    $user = User::factory()->create(['role' => 'inventory']);
    $inventoryEventId = DB::table('erp_audit_events')->insertGetId([
        'action' => 'created',
        'module' => 'inventory',
        'target_type' => 'erp_stock_level',
        'target_id' => '101',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $salesEventId = DB::table('erp_audit_events')->insertGetId([
        'action' => 'created',
        'module' => 'sales',
        'target_type' => 'erp_trade_contract',
        'target_id' => '202',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->actingAs($user);

    $this->post(route('notifications.read-all'))->assertRedirect();

    $this->assertDatabaseHas('erp_notification_reads', ['user_id' => $user->id, 'audit_event_id' => $inventoryEventId]);
    $this->assertDatabaseMissing('erp_notification_reads', ['user_id' => $user->id, 'audit_event_id' => $salesEventId]);
});
