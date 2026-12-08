<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalesEmployeeSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $salesEmployees = DB::table('users')->whereIn('role', ['sales', 'sales_staff'])->orderBy('id')->get(['id']);
            $farmers = DB::table('erp_farmers')->orderBy('id')->get(['id']);
            $commodities = DB::table('erp_commodities')->where('is_active', true)->whereIn('category', ['sugar_product', 'fertilizer'])->orderBy('id')->get(['id']);
            $stockLevels = DB::table('erp_stock_levels')->orderBy('id')->get(['id', 'commodity_id', 'depot_id', 'on_hand_quantity']);
            $zones = DB::table('erp_zones')->orderBy('id')->get(['id']);

            foreach ($salesEmployees as $employeeIndex => $employee) {
                $existingCount = DB::table('erp_sales')->where('created_by', $employee->id)->count();
                for ($saleNumber = $existingCount + 1; $saleNumber <= 50; $saleNumber++) {
                    $commodity = $commodities[($employeeIndex + $saleNumber) % $commodities->count()];
                    $stock = $stockLevels->first(fn (object $level): bool => (int) $level->commodity_id === (int) $commodity->id && (float) $level->on_hand_quantity >= 5);
                    if (! $stock) {
                        continue;
                    }

                    $quantity = 5 + (($employeeIndex + $saleNumber) % 6);
                    $unitPrice = 950 + (($employeeIndex + $saleNumber) % 9) * 25;
                    $total = $quantity * $unitPrice;
                    $saleId = DB::table('erp_sales')->insertGetId([
                        'sale_date' => now()->subDays(($employeeIndex + $saleNumber) % 30)->toDateString(),
                        'farmer_id' => $farmers[($employeeIndex + $saleNumber) % $farmers->count()]->id,
                        'commodity_id' => $commodity->id,
                        'depot_id' => $stock->depot_id,
                        'zone_id' => $zones[($employeeIndex + $saleNumber) % $zones->count()]->id,
                        'distributor' => 'Farmer Support Distribution',
                        'quantity' => $quantity,
                        'price_per_unit' => $unitPrice,
                        'total' => $total,
                        'paid_amount' => $employeeIndex % 2 === 0 ? $total : 0,
                        'payment_status' => $employeeIndex % 2 === 0 ? 'paid' : 'unpaid',
                        'created_by' => $employee->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('erp_sale_stock_allocations')->insert([
                        'sale_id' => $saleId,
                        'stock_level_id' => $stock->id,
                        'quantity' => $quantity,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('erp_stock_levels')->where('id', $stock->id)->decrement('on_hand_quantity', $quantity);
                    $stock->on_hand_quantity -= $quantity;
                }
            }
        });
    }
}
