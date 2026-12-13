<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ErpSampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('ERP sample data is only seeded in the local environment.');

            return;
        }

        $now = now();
        $this->call(DavaoDelSurLocationsSeeder::class);
        $this->call(CommodityCatalogSeeder::class);
        $zoneIds = DB::table('erp_zones')
            ->where('zone_group', 'Davao del Sur Municipality')
            ->orderBy('zone_number')
            ->pluck('id')
            ->all();
        $depotIds = DB::table('erp_depots')->orderBy('code')->pluck('id')->all();
        $commodityIds = DB::table('erp_commodities')->where('category', 'fertilizer')->orderBy('sku')->pluck('id')->all();
        $roleIds = [];

        foreach ([
            ['executive', 'Executive'], ['manager', 'Manager'], ['admin', 'System Administrator'], ['inventory', 'Inventory Staff'],
            ['sales', 'Sales Staff'], ['finance', 'Finance Staff'], ['hr', 'HR Employee'],
            ['subsidy', 'Subsidy Staff'], ['field_operations', 'Field Operations Staff'],
        ] as [$code, $name]) {
            $roleIds[$code] = DB::table('erp_roles')->insertGetId(['code' => $code, 'name' => $name]);
        }

        $farmerIds = [];
        foreach ($commodityIds as $index => $commodityId) {
            $zoneId = $zoneIds[$index % count($zoneIds)];
            $farmerIds[] = DB::table('erp_farmers')->insertGetId([
                'national_id' => sprintf('SYN-FARM-ERP-%03d', $index + 1),
                'full_name' => $this->sampleFarmerName($index + 1),
                'phone' => sprintf('+66000000%03d', $index + 1),
                'municipality' => DB::table('erp_zones')->where('id', $zoneId)->value('name'),
                'province' => 'Davao del Sur',
                'region' => 'Davao Region',
                'zone_id' => $zoneId,
                'status' => ($index + 1) % 3 === 0 ? 'pending_verification' : 'verified',
                'biometric_verified' => ($index + 1) % 3 !== 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $cycleId = DB::table('erp_subsidy_cycles')->insertGetId(['name' => 'Development Fertilizer Offering', 'commodity_id' => $commodityIds[0], 'available_qty' => 1000, 'fiscal_period' => 'DEV-2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open']);

        foreach (range(0, count($commodityIds) - 1) as $index) {
            DB::table('erp_farmer_quotas')->insert(['farmer_id' => $farmerIds[$index], 'subsidy_cycle_id' => $cycleId, 'commodity_id' => $commodityIds[$index], 'allocated_quantity' => 100 + ($index * 10), 'disbursed_quantity' => $index % 2 === 0 ? 40 : 0]);
            $batchId = DB::table('erp_stock_batches')->insertGetId(['lot_number' => sprintf('DEV-LOT-%03d', $index + 1), 'commodity_id' => $commodityIds[$index], 'supplier_name' => 'Sample Supplier '.($index + 1), 'received_at' => $now, 'quality_notes' => 'Development sample record', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_stock_levels')->insert(['depot_id' => $depotIds[$index], 'batch_id' => $batchId, 'commodity_id' => $commodityIds[$index], 'on_hand_quantity' => 500 + ($index * 25), 'capacity_quantity' => 5000, 'reorder_threshold' => 750, 'runway_days' => 20 + $index, 'status' => $index % 4 === 0 ? 'reorder_due' : 'optimal', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('erp_trade_contracts')->insert(['contract_ref' => sprintf('DEV-CONTRACT-%03d', $index + 1), 'commodity_id' => $commodityIds[$index], 'contract_type' => $index % 2 === 0 ? 'domestic' : 'export', 'status' => $index % 3 === 0 ? 'draft' : 'active', 'volume_quantity' => 250 + ($index * 20), 'price_per_unit' => 300, 'counterparty' => 'Sample Counterparty '.($index + 1), 'created_at' => $now, 'updated_at' => $now]);
        }

        foreach (DB::table('users')->whereNotNull('role')->get() as $user) {
            if (isset($roleIds[$user->role])) {
                DB::table('erp_user_roles')->updateOrInsert(['user_id' => $user->id, 'role_id' => $roleIds[$user->role]], ['created_at' => $now, 'updated_at' => $now]);
            }
        }

        $this->call(DavaoDelSurLocationsSeeder::class);

        $this->command?->info('ERP sample data seeded without modifying existing users.');
    }

    private function sampleFarmerName(int $sequence): string
    {
        $firstNames = ['Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Rosa', 'Antonio', 'Carmen', 'Manuel', 'Luz', 'Ramon', 'Elena', 'Andres', 'Teresa', 'Roberto', 'Nena', 'Eduardo', 'Gloria', 'Rogelio', 'Lourdes', 'Fernando', 'Corazon', 'Ricardo', 'Mila', 'Emilio', 'Rosario', 'Danilo', 'Marites', 'Arturo', 'Erlinda'];
        $lastNames = ['Dela Cruz', 'Santos', 'Reyes', 'Garcia', 'Mendoza'];
        $nameIndex = $sequence - 1;

        return $firstNames[$nameIndex % count($firstNames)].' '.$lastNames[intdiv($nameIndex, count($firstNames)) % count($lastNames)];
    }
}
