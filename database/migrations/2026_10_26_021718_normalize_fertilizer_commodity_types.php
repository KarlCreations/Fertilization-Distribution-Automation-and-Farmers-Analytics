<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $types = [
            'Organic Manures & Compost',
            'Filter Press Mud',
            'Biofertilizers',
            'Organo-Mineral Fertilizers',
            'Neem Cake Blended Urea',
            'Gypsum',
            'Zinc Sulphate',
            'Ferrous Sulphate',
            'Foliar Sprays',
        ];

        DB::transaction(function () use ($types): void {
            $fertilizers = DB::table('erp_commodities')
                ->where('category', 'fertilizer')
                ->orderBy('id')
                ->get(['id']);

            if ($fertilizers->isEmpty()) {
                return;
            }

            $canonicalIds = [];
            foreach ($types as $index => $name) {
                $commodity = $fertilizers->get($index);
                if (! $commodity) {
                    $canonicalIds[] = DB::table('erp_commodities')->insertGetId([
                        'sku' => sprintf('FERT-%03d', $index + 1),
                        'name' => $name,
                        'category' => 'fertilizer',
                        'grade' => 'Standard',
                        'unit' => 'MT',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    continue;
                }

                $canonicalIds[] = $commodity->id;
                DB::table('erp_commodities')->where('id', $commodity->id)->update([
                    'sku' => sprintf('FERT-%03d', $index + 1),
                    'name' => $name,
                    'grade' => 'Standard',
                    'unit' => 'MT',
                    'updated_at' => now(),
                ]);
            }

            foreach ($fertilizers->slice(count($types))->values() as $index => $commodity) {
                $replacementId = $canonicalIds[$index % count($canonicalIds)];
                foreach (['erp_farmer_quotas', 'erp_stock_batches', 'erp_stock_levels', 'erp_trade_contracts', 'erp_sales', 'erp_subsidy_cycles'] as $table) {
                    DB::table($table)->where('commodity_id', $commodity->id)->update(['commodity_id' => $replacementId]);
                }
                DB::table('erp_commodities')->where('id', $commodity->id)->delete();
            }
        });
    }

    public function down(): void
    {
        // The migration consolidates duplicate synthetic fertilizer records.
    }
};
