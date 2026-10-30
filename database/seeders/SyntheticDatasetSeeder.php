<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SyntheticDatasetSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');
        foreach (['erp_notification_reads', 'erp_sale_stock_allocations', 'erp_sales', 'erp_field_activities', 'erp_disbursement_records', 'erp_attendance_records', 'erp_leave_requests', 'hr_notification_preferences', 'erp_shifts', 'erp_staffing_actions', 'hr_system_settings', 'erp_expenses', 'erp_audit_events', 'erp_user_roles', 'erp_farmer_quotas', 'erp_stock_levels', 'erp_stock_batches', 'erp_trade_contracts', 'erp_farmers', 'erp_employees', 'erp_subsidy_cycles', 'erp_commodities', 'erp_depots', 'erp_zones', 'erp_regions', 'erp_roles', 'users'] as $table) {
            DB::table($table)->delete();
        }
        DB::statement('PRAGMA foreign_keys = ON');

        $now = now();
        $firstNames = ['Juan', 'Maria', 'Pedro', 'Ana', 'Jose', 'Rosa', 'Miguel', 'Lourdes', 'Carlo', 'Elena', 'Ramon', 'Teresa', 'Andres', 'Celia', 'Paolo'];
        $lastNames = ['Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Bautista', 'Navarro', 'Dela Cruz', 'Ramos', 'Villanueva'];
        $municipalities = ['San Fernando', 'Tarlac City', 'Cabanatuan', 'Malolos', 'Calamba', 'Batangas City', 'Naga', 'Iloilo City', 'Davao City', 'General Santos'];
        $provinces = ['Pampanga', 'Tarlac', 'Nueva Ecija', 'Bulacan', 'Laguna', 'Batangas', 'Camarines Sur', 'Iloilo', 'Davao del Sur', 'South Cotabato'];
        $products = ['Organic Manures & Compost', 'Filter Press Mud', 'Biofertilizers', 'Organo-Mineral Fertilizers', 'Neem Cake Blended Urea', 'Gypsum', 'Zinc Sulphate', 'Ferrous Sulphate', 'Foliar Sprays'];
        $vendors = ['AgriLink Trading', 'FarmSource Philippines', 'Greenfield Supply', 'HarvestBridge Logistics', 'Mabuhay Agri Services', 'Prime Crop Solutions', 'Sunrise Rural Supply', 'Central Luzon Traders'];
        $userIds = [];
        $roles = ['executive', 'manager', 'admin', 'operations_director', 'inventory', 'inventory_staff', 'sales', 'sales_staff', 'finance', 'finance_staff', 'hr', 'hr_employee', 'subsidy', 'subsidy_staff', 'field_operations', 'field_operations_staff'];
        foreach ($roles as $index => $code) {
            DB::table('erp_roles')->insert(['code' => $code, 'name' => ucwords(str_replace('_', ' ', $code)), 'description' => 'Operational role for the fertilizer distribution platform.']);
        }
        for ($i = 1; $i <= 150; $i++) {
            $role = $roles[($i - 1) % count($roles)];
            $userIds[] = DB::table('users')->insertGetId(['name' => 'Synthetic Employee '.$i, 'email' => sprintf('employee%03d@erp.test', $i), 'email_verified_at' => $now, 'password' => Hash::make('Password@123'), 'role' => $role, 'created_at' => $now, 'updated_at' => $now]);
        }
        $regionIds = $zoneIds = $depotIds = [];
        for ($i = 1; $i <= 150; $i++) {
            $regionIds[] = DB::table('erp_regions')->insertGetId(['code' => sprintf('REG-%03d', $i), 'name' => 'Synthetic Region '.$i, 'created_at' => $now, 'updated_at' => $now]);
            $zoneIds[] = DB::table('erp_zones')->insertGetId(['region_id' => $regionIds[$i - 1], 'zone_number' => $i, 'name' => 'Synthetic Zone '.$i, 'zone_group' => 'Cluster '.(($i - 1) % 10 + 1)]);
            $depotIds[] = DB::table('erp_depots')->insertGetId(['zone_id' => $zoneIds[$i - 1], 'code' => sprintf('DEP-%03d', $i), 'name' => 'Synthetic Depot '.$i, 'facility_type' => 'regional', 'capacity_mt' => 5000 + ($i * 10), 'created_at' => $now, 'updated_at' => $now]);
        }
        $commodityIds = $cycleIds = $farmerIds = $employeeIds = $batchIds = $stockIds = $quotaIds = [];
        for ($i = 1; $i <= 150; $i++) {
            $commodityIds[] = DB::table('erp_commodities')->insertGetId(['sku' => sprintf('FERT-%03d', $i), 'name' => 'Synthetic Fertilizer '.$i, 'category' => 'fertilizer', 'grade' => 'Grade '.(($i - 1) % 5 + 1), 'unit' => 'MT', 'is_hazardous' => $i % 17 === 0, 'created_at' => $now, 'updated_at' => $now]);
            $cycleIds[] = DB::table('erp_subsidy_cycles')->insertGetId(['name' => 'Synthetic Subsidy Cycle '.$i, 'fiscal_period' => '2026-Q'.(($i - 1) % 4 + 1), 'starts_on' => now()->subDays(30)->toDateString(), 'ends_on' => now()->addDays(90)->toDateString(), 'status' => $i % 3 === 0 ? 'closed' : 'open']);
            $userId = $userIds[($i - 1) % 150];
            $farmerIds[] = DB::table('erp_farmers')->insertGetId(['national_id' => sprintf('SYN-FARM-%03d', $i), 'full_name' => 'Synthetic Farmer '.$i, 'phone' => '09'.str_pad((string) (170000000 + $i), 9, '0', STR_PAD_LEFT), 'house_address' => $i.' Mabini Street', 'barangay' => 'Barangay '.(($i - 1) % 20 + 1), 'municipality' => 'Synthetic Municipality '.(($i - 1) % 15 + 1), 'province' => 'Synthetic Province '.(($i - 1) % 8 + 1), 'region' => 'Synthetic Region '.(($i - 1) % 10 + 1), 'postal_code' => str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT), 'latitude' => 14.50 + (($i % 30) / 100), 'longitude' => 120.90 + (($i % 30) / 100), 'zone_id' => $zoneIds[$i - 1], 'status' => $i % 10 === 0 ? 'pending_verification' : 'verified', 'biometric_verified' => $i % 10 !== 0, 'registered_by' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            $employeeIds[] = DB::table('erp_employees')->insertGetId(['user_id' => $userId, 'employee_code' => sprintf('SYN-EMP-%03d', $i), 'department' => ['Operations', 'Finance', 'Sales', 'HR'][($i - 1) % 4], 'position' => ['Field Officer', 'Depot Coordinator', 'Finance Analyst', 'Distribution Staff'][($i - 1) % 4], 'zone_id' => $zoneIds[$i - 1], 'depot_id' => $depotIds[$i - 1], 'is_active' => $i % 15 !== 0, 'created_at' => $now, 'updated_at' => $now]);
            $batchIds[] = DB::table('erp_stock_batches')->insertGetId(['lot_number' => sprintf('SYN-LOT-%03d', $i), 'commodity_id' => $commodityIds[$i - 1], 'supplier_name' => 'Synthetic Supplier '.(($i - 1) % 12 + 1), 'received_at' => now()->subDays($i), 'quality_notes' => 'Synthetic quality inspection passed.', 'created_at' => $now, 'updated_at' => $now]);
            $onHand = 100 + ($i * 3);
            $stockIds[] = DB::table('erp_stock_levels')->insertGetId(['depot_id' => $depotIds[$i - 1], 'batch_id' => $batchIds[$i - 1], 'commodity_id' => $commodityIds[$i - 1], 'on_hand_quantity' => $onHand, 'capacity_quantity' => 1000, 'reorder_threshold' => 150, 'out_of_stock_threshold' => 0, 'runway_days' => 20 + ($i % 30), 'status' => $onHand <= 0 ? 'out_of_stock' : ($onHand <= 150 ? 'reorder_due' : 'optimal'), 'created_at' => $now, 'updated_at' => $now]);
            $quotaIds[] = DB::table('erp_farmer_quotas')->insertGetId(['farmer_id' => $farmerIds[$i - 1], 'subsidy_cycle_id' => $cycleIds[$i - 1], 'commodity_id' => $commodityIds[$i - 1], 'allocated_quantity' => 50 + $i, 'disbursed_quantity' => 10 + ($i % 40)]);
        }
        for ($i = 1; $i <= 150; $i++) {
            $userId = $userIds[($i - 1) % 150];
            DB::table('erp_user_roles')->insert(['user_id' => $userId, 'role_id' => (($i - 1) % count($roles)) + 1, 'zone_id' => $zoneIds[$i - 1], 'depot_id' => $depotIds[$i - 1], 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_trade_contracts')->insert(['contract_ref' => sprintf('SYN-CON-%03d', $i), 'commodity_id' => $commodityIds[$i - 1], 'contract_type' => $i % 2 ? 'purchase' : 'sale', 'status' => $i % 4 ? 'active' : 'draft', 'volume_quantity' => 100 + $i, 'price_per_unit' => 1200 + $i, 'counterparty' => 'Synthetic Counterparty '.(($i - 1) % 20 + 1), 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_expenses')->insert(['expense_date' => now()->subDays($i)->toDateString(), 'category' => ['logistics', 'operations', 'payroll', 'maintenance'][($i - 1) % 4], 'description' => 'Synthetic expense '.$i, 'vendor' => 'Synthetic Vendor '.(($i - 1) % 20 + 1), 'amount' => 1000 + ($i * 25), 'status' => $i % 3 ? 'paid' : 'approved', 'notes' => 'Synthetic finance dataset record.', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_shifts')->insert(['employee_id' => $employeeIds[$i - 1], 'shift_type' => 'field_duty', 'shift_date' => now()->addDays($i % 14)->toDateString(), 'zone_id' => $zoneIds[$i - 1], 'depot_id' => $depotIds[$i - 1], 'status' => 'scheduled', 'notes' => 'Synthetic shift.', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_staffing_actions')->insert(['title' => 'Synthetic staffing action '.$i, 'action_type' => 'dispatch', 'employee_id' => $employeeIds[$i - 1], 'zone_id' => $zoneIds[$i - 1], 'status' => $i % 3 ? 'open' : 'completed', 'requested_by' => $userId, 'details' => 'Synthetic operations staffing record.', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_attendance_records')->insert(['employee_id' => $employeeIds[$i - 1], 'date' => now()->subDays($i)->toDateString(), 'status' => $i % 12 === 0 ? 'absent' : 'present', 'clock_in' => '08:00', 'clock_out' => '17:00', 'notes' => 'Synthetic attendance.', 'created_at' => $now, 'updated_at' => $now]);
            if ($i <= 6) {
                $todayStatus = $i === 6 ? 'late' : 'present';
                $todayClockIn = $todayStatus === 'late' ? '09:15' : '08:00';

                DB::table('erp_attendance_records')->insert([
                    'employee_id' => $employeeIds[$i - 1],
                    'date' => now()->toDateString(),
                    'status' => $todayStatus,
                    'clock_in' => $todayClockIn,
                    'clock_out' => null,
                    'notes' => 'Sample attendance for the HR dashboard.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('erp_leave_requests')->insert(['employee_id' => $employeeIds[$i - 1], 'leave_type' => 'annual', 'start_date' => now()->addDays($i)->toDateString(), 'end_date' => now()->addDays($i + 2)->toDateString(), 'reason' => 'Synthetic leave request.', 'status' => $i % 3 ? 'pending' : 'approved', 'reviewed_by' => $userId, 'admin_notes' => null, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('hr_notification_preferences')->insert(['user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_disbursement_records')->insert(['farmer_quota_id' => $quotaIds[$i - 1], 'quantity' => 5 + ($i % 20), 'recorded_by' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_field_activities')->insert(['farmer_id' => $farmerIds[$i - 1], 'zone_id' => $zoneIds[$i - 1], 'assigned_employee_id' => $employeeIds[$i - 1], 'activity_type' => $i % 2 ? 'field_visit' : 'farm_inspection', 'scheduled_at' => now()->addDays($i % 14), 'status' => $i % 4 ? 'pending' : 'completed', 'inspection_notes' => 'Synthetic field activity.', 'result' => $i % 4 ? null : 'Completed synthetic inspection.', 'completed_at' => $i % 4 ? null : $now, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_audit_events')->insert(['user_id' => $userId, 'action' => 'dataset.seeded', 'module' => 'synthetic', 'target_type' => 'dataset', 'target_id' => (string) $i, 'payload' => json_encode(['synthetic' => true, 'record' => $i], JSON_THROW_ON_ERROR), 'created_at' => $now, 'updated_at' => $now]);
        }
        for ($i = 1; $i <= 150; $i++) {
            $quantity = 5 + ($i % 10);
            $total = $quantity * (1200 + $i);
            $saleId = DB::table('erp_sales')->insertGetId(['sale_date' => now()->subDays($i)->toDateString(), 'farmer_id' => $farmerIds[$i - 1], 'commodity_id' => $commodityIds[$i - 1], 'depot_id' => $depotIds[$i - 1], 'zone_id' => $zoneIds[$i - 1], 'distributor' => 'Synthetic Distributor '.(($i - 1) % 20 + 1), 'quantity' => $quantity, 'price_per_unit' => 1200 + $i, 'total' => $total, 'paid_amount' => $i % 3 ? $total : 0, 'payment_status' => $i % 3 ? 'paid' : 'unpaid', 'created_by' => $userIds[$i - 1], 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_sale_stock_allocations')->insert(['sale_id' => $saleId, 'stock_level_id' => $stockIds[$i - 1], 'quantity' => $quantity, 'created_at' => $now, 'updated_at' => $now]);
        }
        for ($i = 1; $i <= 150; $i++) {
            DB::table('hr_system_settings')->insert(['key' => 'synthetic_setting_'.$i, 'value' => 'Synthetic value '.$i, 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}
