<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $renames = [
            'erp_stock_levels' => [
                'on_hand_qty' => 'on_hand_quantity',
                'capacity_qty' => 'capacity_quantity',
                'reorder_point' => 'reorder_threshold',
            ],
            'erp_farmer_quotas' => [
                'allocated_qty' => 'allocated_quantity',
                'disbursed_qty' => 'disbursed_quantity',
                'cycle_id' => 'subsidy_cycle_id',
            ],
            'erp_stock_batches' => ['lot_no' => 'lot_number'],
            'erp_zones' => ['zone_no' => 'zone_number'],
            'erp_trade_contracts' => [
                'volume_mt' => 'volume_quantity',
                'price_per_mt' => 'price_per_unit',
            ],
            'erp_sales' => [
                'unit_price' => 'price_per_unit',
                'amount_paid' => 'paid_amount',
                'total' => 'total_amount',
            ],
        ];

        foreach ($renames as $table => $columns) {
            foreach ($columns as $from => $to) {
                if (Schema::hasColumn($table, $from) && ! Schema::hasColumn($table, $to)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($from, $to): void {
                        $blueprint->renameColumn($from, $to);
                    });
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $renames = [
            'erp_stock_levels' => ['on_hand_quantity' => 'on_hand_qty', 'capacity_quantity' => 'capacity_qty', 'reorder_threshold' => 'reorder_point'],
            'erp_farmer_quotas' => ['allocated_quantity' => 'allocated_qty', 'disbursed_quantity' => 'disbursed_qty', 'subsidy_cycle_id' => 'cycle_id'],
            'erp_stock_batches' => ['lot_number' => 'lot_no'],
            'erp_zones' => ['zone_number' => 'zone_no'],
            'erp_trade_contracts' => ['volume_quantity' => 'volume_mt', 'price_per_unit' => 'price_per_mt'],
            'erp_sales' => ['price_per_unit' => 'unit_price', 'paid_amount' => 'amount_paid', 'total_amount' => 'total'],
        ];

        foreach ($renames as $table => $columns) {
            foreach ($columns as $from => $to) {
                if (Schema::hasColumn($table, $from) && ! Schema::hasColumn($table, $to)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($from, $to): void {
                        $blueprint->renameColumn($from, $to);
                    });
                }
            }
        }
    }
};
