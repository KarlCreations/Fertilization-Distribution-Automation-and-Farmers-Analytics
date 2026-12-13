<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    /**
     * Demo accounts behind the "Development quick access" buttons on the login page.
     *
     * This list is the single source of truth: the login controller shares it with the
     * frontend in local environments, and this seeder persists the matching credentials.
     *
     * @return array<int, array{label: string, name: string, email: string, password: string, role: string}>
     */
    public static function accounts(): array
    {
        return [
            [
                'label' => 'Executive overview',
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'role' => 'executive',
            ],
            [
                'label' => 'Inventory staff',
                'name' => 'Inventory Staff',
                'email' => 'inventory.staff@example.com',
                'password' => 'Inventory@12345',
                'role' => 'inventory_staff',
            ],
            [
                'label' => 'Sales staff',
                'name' => 'Sales Staff',
                'email' => 'sales.staff@example.com',
                'password' => 'Sales@12345',
                'role' => 'sales_staff',
            ],
            [
                'label' => 'Finance staff',
                'name' => 'Finance Staff',
                'email' => 'finance.staff@example.com',
                'password' => 'Finance@12345',
                'role' => 'finance_staff',
            ],
            [
                'label' => 'HR employee',
                'name' => 'HR Employee',
                'email' => 'hr.employee@example.com',
                'password' => 'Hr@12345',
                'role' => 'hr_employee',
            ],
            [
                'label' => 'Subsidy staff',
                'name' => 'Subsidy Staff',
                'email' => 'subsidy.staff@example.com',
                'password' => 'Subsidy@12345',
                'role' => 'subsidy_staff',
            ],
            [
                'label' => 'Field operations',
                'name' => 'Field Operations',
                'email' => 'field.operations@example.com',
                'password' => 'FieldOps@12345',
                'role' => 'field_operations_staff',
            ],
        ];
    }

    /**
     * Credentials shared with the login page for the quick access buttons.
     *
     * @return array<int, array{label: string, email: string, password: string}>
     */
    public static function quickAccess(): array
    {
        return array_map(
            fn (array $account): array => [
                'label' => $account['label'],
                'email' => $account['email'],
                'password' => $account['password'],
            ],
            self::accounts(),
        );
    }

    /**
     * Create or restore the demo accounts so every quick access button signs in.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Demo accounts are only seeded in the local environment.');

            return;
        }

        foreach (self::accounts() as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                ],
            );
        }
    }
}
