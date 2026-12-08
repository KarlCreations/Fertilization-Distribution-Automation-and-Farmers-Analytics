<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DevelopmentQuickAccessSeeder extends Seeder
{
    /**
     * @return list<array{label: string, email: string, password: string, role: string}>
     */
    public static function quickAccess(): array
    {
        return array_map(
            static fn (array $account): array => [
                'label' => $account['name'],
                'email' => $account['email'],
                'password' => $account['password'],
                'role' => $account['role'],
            ],
            self::accounts(),
        );
    }

    /**
     * @return list<array{name: string, email: string, password: string, role: string}>
     */
    private static function accounts(): array
    {
        return [
            ['name' => 'Executive Demo', 'email' => 'test@example.com', 'password' => 'password', 'role' => 'executive'],
            ['name' => 'Manager Demo', 'email' => 'manager@example.com', 'password' => 'Manager@12345', 'role' => 'manager'],
            ['name' => 'Inventory Staff Demo', 'email' => 'inventory.staff@example.com', 'password' => 'Inventory@12345', 'role' => 'inventory'],
            ['name' => 'Sales Staff Demo', 'email' => 'sales.staff@example.com', 'password' => 'Sales@12345', 'role' => 'sales'],
            ['name' => 'Finance Staff Demo', 'email' => 'finance.staff@example.com', 'password' => 'Finance@12345', 'role' => 'finance'],
            ['name' => 'HR Employee Demo', 'email' => 'hr.employee@example.com', 'password' => 'Hr@12345', 'role' => 'hr'],
            ['name' => 'Subsidy Staff Demo', 'email' => 'subsidy.staff@example.com', 'password' => 'Subsidy@12345', 'role' => 'subsidy'],
            ['name' => 'Field Operations Supervisor Demo', 'email' => 'field.operations@example.com', 'password' => 'FieldOps@12345', 'role' => 'field_operations'],
            ['name' => 'Field Operations Staff Demo', 'email' => 'field.operations.staff@example.com', 'password' => 'FieldStaff@12345', 'role' => 'field_operations_staff'],
            ['name' => 'Farmer Demo', 'email' => 'farmer@example.com', 'password' => 'Farmer@12345', 'role' => 'farmer'],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Development quick-access accounts can only be seeded in local or testing environments.');
        }

        $accounts = self::accounts();

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $account['password'],
                    'role' => $account['role'],
                    'email_verified_at' => now(),
                    'farmer_id' => $account['role'] === 'farmer' ? DB::table('erp_farmers')->value('id') : null,
                ],
            );
        }
    }
}
