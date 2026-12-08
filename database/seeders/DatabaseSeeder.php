<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Demo and sample account seeders only run in the local environment.');

            return;
        }

        User::factory()->create([
            'name' => 'Test User',
            'password' => Hash::make('password'),
        ]);

        $this->call(DemoAccountsSeeder::class);
        $this->call(SyntheticDatasetSeeder::class);
        $this->call(DevelopmentQuickAccessSeeder::class);
    }
}
