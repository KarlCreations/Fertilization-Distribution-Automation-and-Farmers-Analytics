<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FinanceExpenseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $categories = [
            ['category' => 'logistics', 'description' => 'Inter-depot fertilizer transport', 'vendor' => 'Northline Logistics', 'amount' => 18500, 'status' => 'paid'],
            ['category' => 'operations', 'description' => 'Depot handling and loading services', 'vendor' => 'AgriWorks Services', 'amount' => 12750, 'status' => 'paid'],
            ['category' => 'subsidy_distribution', 'description' => 'Field distribution support', 'vendor' => 'Rural Reach Cooperative', 'amount' => 22400, 'status' => 'approved'],
            ['category' => 'maintenance', 'description' => 'Warehouse equipment maintenance', 'vendor' => 'FarmTech Maintenance', 'amount' => 9600, 'status' => 'paid'],
            ['category' => 'payroll', 'description' => 'Field operations allowances', 'vendor' => 'Internal payroll', 'amount' => 31800, 'status' => 'approved'],
            ['category' => 'utilities', 'description' => 'Depot utilities and connectivity', 'vendor' => 'Regional Utilities', 'amount' => 7400, 'status' => 'paid'],
        ];

        foreach ($categories as $index => $expense) {
            DB::table('erp_expenses')->updateOrInsert(
                ['description' => $expense['description']],
                [...$expense, 'expense_date' => now()->subDays($index * 7)->toDateString(), 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }
}
