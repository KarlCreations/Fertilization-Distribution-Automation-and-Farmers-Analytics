<?php

use Database\Seeders\DavaoDelSurLocationsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        (new DavaoDelSurLocationsSeeder)->run();

        DB::transaction(function (): void {
            $firstNames = ['Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Rosa', 'Antonio', 'Carmen', 'Manuel', 'Luz', 'Ramon', 'Elena', 'Andres', 'Teresa', 'Roberto', 'Nena', 'Eduardo', 'Gloria', 'Rogelio', 'Lourdes', 'Fernando', 'Corazon', 'Ricardo', 'Mila', 'Emilio', 'Rosario', 'Danilo', 'Marites', 'Arturo', 'Erlinda'];
            $lastNames = ['Dela Cruz', 'Santos', 'Reyes', 'Garcia', 'Mendoza'];

            foreach (DB::table('erp_farmers')->where('national_id', 'like', 'SYN-FARM-%')->orderBy('national_id')->get(['id', 'national_id']) as $farmer) {
                if (! preg_match('/SYN-FARM-(\d+)$/', (string) $farmer->national_id, $matches)) {
                    continue;
                }

                $nameIndex = (int) $matches[1] - 1;
                $fullName = $firstNames[$nameIndex % count($firstNames)].' '.$lastNames[intdiv($nameIndex, count($firstNames)) % count($lastNames)];

                DB::table('erp_farmers')->where('id', $farmer->id)->update([
                    'full_name' => $fullName,
                    'updated_at' => now(),
                ]);
            }

            $catalog = [
                ['sku' => 'FERT-001', 'name' => 'Atlas Super Gro', 'category' => 'fertilizer'],
                ['sku' => 'FERT-002', 'name' => 'Diammonium Phosphate', 'category' => 'fertilizer'],
                ['sku' => 'FERT-003', 'name' => 'Atlas Perfect Gro', 'category' => 'fertilizer'],
                ['sku' => 'FERT-004', 'name' => 'Solophos', 'category' => 'fertilizer'],
                ['sku' => 'FERT-005', 'name' => 'Bio-N', 'category' => 'fertilizer'],
                ['sku' => 'FERT-006', 'name' => 'Mudpress', 'category' => 'fertilizer'],
                ['sku' => 'FERT-007', 'name' => 'YaraVera Viking Ship Urea', 'category' => 'fertilizer'],
                ['sku' => 'FERT-008', 'name' => 'Swire Ammosul', 'category' => 'fertilizer'],
                ['sku' => 'FERT-009', 'name' => 'Atlas Hi Yield Gro', 'category' => 'fertilizer'],
                ['sku' => 'FERT-010', 'name' => 'Swire Ammonium Chloride', 'category' => 'fertilizer'],
                ['sku' => 'FERT-011', 'name' => 'Nutrio', 'category' => 'fertilizer'],
                ['sku' => 'FERT-012', 'name' => 'Muriate of Potash', 'category' => 'fertilizer'],
                ['sku' => 'FERT-013', 'name' => 'YaraMila Winner', 'category' => 'fertilizer'],
                ['sku' => 'FERT-014', 'name' => 'Potassium Silicate', 'category' => 'fertilizer'],
                ['sku' => 'FERT-015', 'name' => 'Neem Cake', 'category' => 'fertilizer'],
                ['sku' => 'SUGAR-001', 'name' => 'Brown Sugar', 'category' => 'sugar_product'],
                ['sku' => 'SUGAR-002', 'name' => 'White Sugar', 'category' => 'sugar_product'],
                ['sku' => 'SUGAR-003', 'name' => 'Molasses', 'category' => 'sugar_product'],
            ];

            foreach ($catalog as $commodity) {
                $existingCommodity = DB::table('erp_commodities')->where('sku', $commodity['sku'])->first(['id', 'unit']);

                if ($existingCommodity !== null) {
                    $this->convertCommodityMassToKilograms((int) $existingCommodity->id, (string) $existingCommodity->unit);
                }

                $attributes = [
                    ...$commodity,
                    'grade' => 'Standard',
                    'unit' => 'Kg',
                    'is_hazardous' => false,
                    'is_active' => true,
                    'updated_at' => now(),
                ];

                if ($existingCommodity === null) {
                    DB::table('erp_commodities')->insert([...$attributes, 'created_at' => now()]);

                    continue;
                }

                DB::table('erp_commodities')->where('id', $existingCommodity->id)->update($attributes);
            }
        });
    }

    private function convertCommodityMassToKilograms(int $commodityId, string $sourceUnit): void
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

        if ($sourceGrams === null) {
            throw new RuntimeException("Cannot convert commodity units from {$sourceUnit} to Kg.");
        }

        $factor = $sourceGrams / $gramsPerUnit['kg'];

        if ($factor === 1.0) {
            return;
        }

        foreach ([
            'erp_stock_levels' => ['on_hand_quantity', 'capacity_quantity', 'reorder_threshold', 'out_of_stock_threshold'],
            'erp_farmer_quotas' => ['allocated_quantity', 'disbursed_quantity'],
            'erp_subsidy_cycles' => ['available_qty'],
            'erp_sales' => ['quantity', 'price_per_unit'],
            'erp_trade_contracts' => ['volume_quantity', 'price_per_unit'],
        ] as $table => $columns) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'commodity_id')) {
                continue;
            }

            $availableColumns = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn($table, $column)));

            if ($availableColumns === []) {
                continue;
            }

            foreach (DB::table($table)->where('commodity_id', $commodityId)->get(['id', ...$availableColumns]) as $record) {
                $updates = [];

                foreach ($availableColumns as $column) {
                    if ($record->{$column} === null) {
                        continue;
                    }

                    $isUnitPrice = $column === 'price_per_unit';
                    $updates[$column] = $isUnitPrice
                        ? round((float) $record->{$column} / $factor, 8)
                        : (float) $record->{$column} * $factor;
                }

                if ($updates !== []) {
                    DB::table($table)->where('id', $record->id)->update($updates);
                }
            }
        }

        $stockIds = DB::table('erp_stock_levels')->where('commodity_id', $commodityId)->pluck('id');

        if ($stockIds->isNotEmpty() && Schema::hasTable('erp_sale_stock_allocations') && Schema::hasColumn('erp_sale_stock_allocations', 'quantity')) {
            DB::table('erp_sale_stock_allocations')->whereIn('stock_level_id', $stockIds)->update([
                'quantity' => DB::raw('quantity * '.$factor),
            ]);
        }

        $quotaIds = DB::table('erp_farmer_quotas')->where('commodity_id', $commodityId)->pluck('id');

        if ($quotaIds->isNotEmpty() && Schema::hasTable('erp_disbursement_records') && Schema::hasColumn('erp_disbursement_records', 'quantity')) {
            DB::table('erp_disbursement_records')->whereIn('farmer_quota_id', $quotaIds)->update([
                'quantity' => DB::raw('quantity * '.$factor),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Canonical locations, catalog, converted quantities, and seeded names are retained to avoid breaking references.
    }
};
