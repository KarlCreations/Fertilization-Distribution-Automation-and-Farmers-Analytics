<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HrAnalyticsDatasetSeeder extends Seeder
{
    /**
     * Seed a reproducible employee dataset for HR analytics.
     */
    public function run(): void
    {
        $now = now();
        $random = fn (int $minimum, int $maximum): int => mt_rand($minimum, $maximum);
        $passwordHash = Hash::make('password');
        $roles = [
            'hr',
            'field_operations',
            'field_operations_staff',
            'inventory',
            'sales',
            'finance',
            'subsidy',
            'executive',
        ];
        $assignments = [
            'hr' => [
                'department' => 'HR & Workforce',
                'positions' => ['HR Specialist', 'Recruitment Coordinator', 'People Analytics Analyst'],
            ],
            'field_operations' => [
                'department' => 'Field Operations',
                'positions' => ['Field Supervisor', 'Field Operations Officer', 'Field Logistics Coordinator'],
            ],
            'field_operations_staff' => [
                'department' => 'Field Operations',
                'positions' => ['Field Verification Staff', 'Field Activity Coordinator', 'Delivery Confirmation Officer'],
            ],
            'inventory' => [
                'department' => 'Inventory & Warehouses',
                'positions' => ['Inventory Analyst', 'Depot Manager', 'Warehouse Coordinator'],
            ],
            'sales' => [
                'department' => 'Sales & Commodities',
                'positions' => ['Sales Officer', 'Regional Sales Coordinator', 'Account Executive'],
            ],
            'finance' => [
                'department' => 'Finance & Impact',
                'positions' => ['Finance Analyst', 'Payroll Specialist', 'Budget Officer'],
            ],
            'subsidy' => [
                'department' => 'Farmer Subsidies',
                'positions' => ['Subsidy Officer', 'Compliance Analyst', 'Farmer Support Coordinator'],
            ],
            'executive' => [
                'department' => 'Executive Office',
                'positions' => ['Operations Manager', 'Program Manager', 'Executive Coordinator'],
            ],
        ];
        $firstNames = ['Alex', 'Amara', 'Beatrice', 'Carlos', 'Daniel', 'Elena', 'Fatima', 'Grace', 'Hannah', 'Ibrahim', 'Jasmine', 'Jonas', 'Lina', 'Marcus', 'Nadia', 'Noah', 'Olivia', 'Priya', 'Rafael', 'Sofia'];
        $lastNames = ['Adams', 'Bautista', 'Bennett', 'Cruz', 'Dela Cruz', 'Flores', 'Garcia', 'Hassan', 'Jenkins', 'Khan', 'Lee', 'Martinez', 'Morgan', 'Okafor', 'Reyes', 'Santos', 'Scott', 'Singh', 'Taylor', 'Wilson'];
        $zones = DB::table('erp_zones')->orderBy('id')->get();
        $depots = DB::table('erp_depots')->orderBy('id')->get();

        mt_srand(20261021);

        foreach (range(1, 100) as $number) {
            $role = $roles[$random(0, count($roles) - 1)];
            $assignment = $assignments[$role];
            $name = $firstNames[$random(0, count($firstNames) - 1)].' '.$lastNames[$random(0, count($lastNames) - 1)];
            $email = sprintf('employee%03d@erp.org', $number);
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => $role,
                    'password' => $passwordHash,
                    'email_verified_at' => $now,
                ],
            );

            DB::table('erp_employees')->updateOrInsert(
                ['employee_code' => sprintf('EMP-ANL-%03d', $number)],
                [
                    'user_id' => $user->id,
                    'department' => $assignment['department'],
                    'position' => $assignment['positions'][$random(0, count($assignment['positions']) - 1)],
                    'zone_id' => $zones->isNotEmpty() ? $zones[($number - 1) % $zones->count()]->id : null,
                    'depot_id' => $depots->isNotEmpty() ? $depots[($number - 1) % $depots->count()]->id : null,
                    'is_active' => $random(1, 100) > 12,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $this->command?->info('Seeded 100 HR analytics employees with randomized roles and positions.');
    }
}
