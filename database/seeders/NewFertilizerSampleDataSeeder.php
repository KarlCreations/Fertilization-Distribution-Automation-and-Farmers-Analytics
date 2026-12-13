<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NewFertilizerSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'Atlas Super Gro', 'Diammonium Phosphate', 'Atlas Perfect Gro',
            'Solophos', 'Bio-N', 'Mudpress', 'YaraVera Viking Ship Urea',
            'Swire Ammosul', 'Atlas Hi Yield Gro', 'Swire Ammonium Chloride',
            'Nutrio', 'Muriate of Potash', 'YaraMila Winner',
            'Potassium Silicate', 'Neem Cake',
        ];

        DB::transaction(function () use ($types): void {
            $fertilizerIds = DB::table('erp_commodities')->where('category', 'fertilizer')->pluck('id');

            if ($fertilizerIds->isNotEmpty()) {
                $quotaIds = DB::table('erp_farmer_quotas')->whereIn('commodity_id', $fertilizerIds)->pluck('id');
                DB::table('erp_disbursement_records')->whereIn('farmer_quota_id', $quotaIds)->delete();
                DB::table('erp_farmer_quotas')->whereIn('commodity_id', $fertilizerIds)->delete();
                $saleIds = DB::table('erp_sales')->whereIn('commodity_id', $fertilizerIds)->pluck('id');
                DB::table('erp_sale_stock_allocations')->whereIn('sale_id', $saleIds)->delete();
                DB::table('erp_sales')->whereIn('commodity_id', $fertilizerIds)->delete();
                DB::table('erp_stock_levels')->whereIn('commodity_id', $fertilizerIds)->delete();
                DB::table('erp_stock_batches')->whereIn('commodity_id', $fertilizerIds)->delete();
                DB::table('erp_trade_contracts')->whereIn('commodity_id', $fertilizerIds)->delete();
                DB::table('erp_subsidy_cycles')->whereIn('commodity_id', $fertilizerIds)->delete();
                DB::table('erp_commodities')->whereIn('id', $fertilizerIds)->delete();
            }

            $now = now();
            $sampleCount = 150;
            $farmerIds = DB::table('erp_farmers')->orderBy('id')->limit($sampleCount)->pluck('id')->values();
            $depotIds = DB::table('erp_depots')->orderBy('id')->limit($sampleCount)->pluck('id')->values();
            $zoneIds = DB::table('erp_zones')->orderBy('id')->limit($sampleCount)->pluck('id')->values();
            $userIds = DB::table('users')->orderBy('id')->limit($sampleCount)->pluck('id')->values();
            $commodityIds = [];

            foreach ($types as $index => $name) {
                $commodityIds[] = DB::table('erp_commodities')->insertGetId([
                    'sku' => sprintf('FERT-%03d', $index + 1), 'name' => $name,
                    'category' => 'fertilizer', 'grade' => 'Standard', 'unit' => 'Kg',
                    'is_hazardous' => false, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            for ($index = 0; $index < $sampleCount; $index++) {
                $typeIndex = $index % count($types);
                $name = $types[$typeIndex];
                $commodityId = $commodityIds[$typeIndex];
                $cycleId = DB::table('erp_subsidy_cycles')->insertGetId([
                    'name' => $name.' Farmer Support Offering', 'commodity_id' => $commodityId,
                    'available_qty' => 2500 + ($index * 25), 'fiscal_period' => '2026-Q'.(($index % 4) + 1),
                    'starts_on' => $now->copy()->subDays($index % 60)->toDateString(), 'ends_on' => $now->copy()->addDays(90 + ($index % 60))->toDateString(), 'status' => $index % 5 === 0 ? 'planned' : 'open',
                ]);
                $batchId = DB::table('erp_stock_batches')->insertGetId([
                    'lot_number' => sprintf('FERT-LOT-%03d', $index + 1), 'commodity_id' => $commodityId,
                    'supplier_name' => ['GreenGrow Organics', 'Central Soil Works', 'BioHarvest Labs'][$index % 3],
                    'received_at' => $now->copy()->subDays($index + 2), 'quality_notes' => 'Quality checked and approved for farmer distribution.',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $onHand = 900 - (($index % 12) * 55);
                $stockId = DB::table('erp_stock_levels')->insertGetId([
                    'depot_id' => $depotIds[$index % $depotIds->count()], 'batch_id' => $batchId, 'commodity_id' => $commodityId,
                    'on_hand_quantity' => $onHand, 'capacity_quantity' => 2000, 'reorder_threshold' => 300,
                    'out_of_stock_threshold' => 0, 'runway_days' => 18 + ($index % 30),
                    'status' => $onHand <= 300 ? 'reorder_due' : 'optimal', 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('erp_farmer_quotas')->insert([
                    'farmer_id' => $farmerIds[$index % $farmerIds->count()], 'subsidy_cycle_id' => $cycleId, 'commodity_id' => $commodityId,
                    'allocated_quantity' => 80 + ($index % 10) * 10, 'disbursed_quantity' => 20 + ($index % 5) * 5,
                ]);
                DB::table('erp_trade_contracts')->insert([
                    'contract_ref' => sprintf('FERT-CON-%03d', $index + 1), 'commodity_id' => $commodityId,
                    'contract_type' => 'purchase', 'status' => $index % 3 === 0 ? 'draft' : 'active',
                    'volume_quantity' => 500 + (($index % 20) * 50), 'price_per_unit' => 950 + ($typeIndex * 25),
                    'counterparty' => ['AgriLink Trading', 'HarvestBridge Logistics', 'Greenfield Supply'][$index % 3],
                    'created_by' => $userIds[$index % $userIds->count()], 'created_at' => $now, 'updated_at' => $now,
                ]);
                $quantity = 12 + ($index % 18);
                $unitPrice = 950 + ($typeIndex * 25);
                $saleId = DB::table('erp_sales')->insertGetId([
                    'sale_date' => $now->copy()->subDays($index + 1)->toDateString(), 'farmer_id' => $farmerIds[$index % $farmerIds->count()],
                    'commodity_id' => $commodityId, 'depot_id' => $depotIds[$index % $depotIds->count()], 'zone_id' => $zoneIds[$index % $zoneIds->count()],
                    'distributor' => 'Farmer Support Distribution', 'quantity' => $quantity, 'price_per_unit' => $unitPrice,
                    'total' => $quantity * $unitPrice, 'paid_amount' => $index % 2 ? 0 : $quantity * $unitPrice,
                    'payment_status' => $index % 2 ? 'unpaid' : 'paid', 'created_by' => $userIds[$index % $userIds->count()], 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('erp_sale_stock_allocations')->insert(['sale_id' => $saleId, 'stock_level_id' => $stockId, 'quantity' => $quantity, 'created_at' => $now, 'updated_at' => $now]);
            }
        });
    }
}
