<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CommodityCatalogSeeder extends Seeder
{
    /** @var list<array{sku: string, name: string, unit: string, category: string}> */
    private const CATALOG = [
        ['sku' => 'FERT-001', 'name' => 'Atlas Super Gro', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-002', 'name' => 'Diammonium Phosphate', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-003', 'name' => 'Atlas Perfect Gro', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-004', 'name' => 'Solophos', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-005', 'name' => 'Bio-N', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-006', 'name' => 'Mudpress', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-007', 'name' => 'YaraVera Viking Ship Urea', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-008', 'name' => 'Swire Ammosul', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-009', 'name' => 'Atlas Hi Yield Gro', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-010', 'name' => 'Swire Ammonium Chloride', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-011', 'name' => 'Nutrio', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-012', 'name' => 'Muriate of Potash', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-013', 'name' => 'YaraMila Winner', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-014', 'name' => 'Potassium Silicate', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'FERT-015', 'name' => 'Neem Cake', 'unit' => 'Kg', 'category' => 'fertilizer'],
        ['sku' => 'SUGAR-001', 'name' => 'Brown Sugar', 'unit' => 'Kg', 'category' => 'sugar_product'],
        ['sku' => 'SUGAR-002', 'name' => 'White Sugar', 'unit' => 'Kg', 'category' => 'sugar_product'],
        ['sku' => 'SUGAR-003', 'name' => 'Molasses', 'unit' => 'Kg', 'category' => 'sugar_product'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('The development commodity catalog is only seeded in the local environment.');

            return;
        }

        DB::transaction(function (): void {
            $existingCommodities = DB::table('erp_commodities')->orderBy('id')->get();
            $commoditiesBySku = $existingCommodities->keyBy('sku');
            $canonicalIds = [];

            foreach (self::CATALOG as $index => $commodity) {
                $existing = $commoditiesBySku->get($commodity['sku']) ?? $existingCommodities->get($index);
                $attributes = [
                    ...$commodity,
                    'grade' => 'Standard',
                    'is_hazardous' => false,
                    'is_active' => true,
                    'updated_at' => now(),
                ];

                if ($existing === null) {
                    $canonicalIds[] = (int) DB::table('erp_commodities')->insertGetId([
                        ...$attributes,
                        'created_at' => now(),
                    ]);

                    continue;
                }

                $canonicalIds[] = (int) $existing->id;
                DB::table('erp_commodities')->where('id', $existing->id)->update($attributes);
            }

            $canonicalIdSet = array_fill_keys($canonicalIds, true);
            $commodityMap = [];
            $conversionFactors = [];

            foreach ($existingCommodities as $index => $commodity) {
                $catalogIndex = collect(self::CATALOG)->search(fn (array $item): bool => $item['sku'] === $commodity->sku);
                $catalogIndex = $catalogIndex === false ? $index % count(self::CATALOG) : $catalogIndex;
                $targetId = $canonicalIds[$catalogIndex];
                $targetUnit = self::CATALOG[$catalogIndex]['unit'];
                $commodityMap[(int) $commodity->id] = $targetId;
                $conversionFactors[(int) $commodity->id] = $this->conversionFactor((string) $commodity->unit, $targetUnit);
            }

            $stockFactors = DB::table('erp_stock_levels')
                ->get(['id', 'commodity_id'])
                ->mapWithKeys(fn (object $stock): array => [(int) $stock->id => $conversionFactors[(int) $stock->commodity_id] ?? 1.0]);
            $quotaFactors = DB::table('erp_farmer_quotas')
                ->get(['id', 'commodity_id'])
                ->mapWithKeys(fn (object $quota): array => [(int) $quota->id => $conversionFactors[(int) $quota->commodity_id] ?? 1.0]);

            $this->scaleQuantities('erp_stock_levels', 'commodity_id', [
                'on_hand_quantity',
                'capacity_quantity',
                'reorder_threshold',
                'out_of_stock_threshold',
            ], $conversionFactors);
            $this->scaleQuantities('erp_farmer_quotas', 'commodity_id', ['allocated_quantity', 'disbursed_quantity'], $conversionFactors);
            $this->scaleQuantities('erp_subsidy_cycles', 'commodity_id', ['available_qty'], $conversionFactors);
            $this->scaleQuantities('erp_sales', 'commodity_id', ['quantity'], $conversionFactors, ['price_per_unit']);
            $this->scaleQuantities('erp_trade_contracts', 'commodity_id', ['volume_quantity'], $conversionFactors, ['price_per_unit']);
            $this->scaleQuantities('erp_sale_stock_allocations', 'stock_level_id', ['quantity'], $stockFactors->all());
            $this->scaleQuantities('erp_disbursement_records', 'farmer_quota_id', ['quantity'], $quotaFactors->all());

            foreach (['erp_stock_batches', 'erp_stock_levels', 'erp_farmer_quotas', 'erp_sales', 'erp_trade_contracts', 'erp_subsidy_cycles'] as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'commodity_id')) {
                    continue;
                }

                foreach ($commodityMap as $oldId => $newId) {
                    if ($oldId !== $newId) {
                        DB::table($table)->where('commodity_id', $oldId)->update(['commodity_id' => $newId]);
                    }
                }
            }

            DB::table('erp_commodities')->whereNotIn('id', array_keys($canonicalIdSet))->delete();
        });
    }

    private function conversionFactor(string $sourceUnit, string $targetUnit): float
    {
        $gramsPerUnit = [
            'mt' => 1_000_000,
            'metric ton' => 1_000_000,
            'metric tons' => 1_000_000,
            'kg' => 1_000,
            'kilogram' => 1_000,
            'kilograms' => 1_000,
            'g' => 1,
            'gram' => 1,
            'grams' => 1,
        ];
        $sourceGrams = $gramsPerUnit[strtolower(trim($sourceUnit))] ?? null;
        $targetGrams = $gramsPerUnit[strtolower(trim($targetUnit))] ?? null;

        if ($sourceGrams === null || $targetGrams === null) {
            throw new RuntimeException("Cannot convert commodity units from {$sourceUnit} to {$targetUnit}.");
        }

        return $sourceGrams / $targetGrams;
    }

    /**
     * @param  list<string>  $quantityColumns
     * @param  array<int, float>  $factors
     * @param  list<string>  $inversePriceColumns
     */
    private function scaleQuantities(
        string $table,
        string $factorKey,
        array $quantityColumns,
        array $factors,
        array $inversePriceColumns = [],
    ): void {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $factorKey) || ! Schema::hasColumn($table, 'id')) {
            return;
        }

        $quantityColumns = array_values(array_filter($quantityColumns, fn (string $column): bool => Schema::hasColumn($table, $column)));
        $inversePriceColumns = array_values(array_filter($inversePriceColumns, fn (string $column): bool => Schema::hasColumn($table, $column)));

        if ($quantityColumns === [] && $inversePriceColumns === []) {
            return;
        }

        foreach (DB::table($table)->get(['id', $factorKey, ...$quantityColumns, ...$inversePriceColumns]) as $record) {
            $factor = $factors[(int) $record->{$factorKey}] ?? 1.0;

            if ($factor === 1.0) {
                continue;
            }

            $updates = [];

            foreach ($quantityColumns as $column) {
                $updates[$column] = (float) $record->{$column} * $factor;
            }

            foreach ($inversePriceColumns as $column) {
                if ($record->{$column} !== null) {
                    $updates[$column] = round((float) $record->{$column} / $factor, 8);
                }
            }

            DB::table($table)->where('id', $record->id)->update($updates);
        }
    }
}
