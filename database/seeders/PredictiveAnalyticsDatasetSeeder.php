<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PredictiveAnalyticsDatasetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (DB::table('erp_audit_events')->where('module', 'predictive_dataset')->exists()) {
            $this->command?->info('Predictive analytics dataset already exists; no rows were added.');

            return;
        }

        $userIds = DB::table('users')->pluck('id');
        $farmerIds = DB::table('erp_farmers')->pluck('id');
        $commodityIds = DB::table('erp_commodities')->where('is_active', true)->pluck('id');
        $depotIds = DB::table('erp_depots')->pluck('id');
        $zoneIds = DB::table('erp_zones')->pluck('id');
        $employees = DB::table('erp_employees')->where('is_active', true)->get(['id', 'user_id']);

        if ($userIds->isEmpty() || $farmerIds->isEmpty() || $commodityIds->isEmpty() || $depotIds->isEmpty() || $zoneIds->isEmpty() || $employees->isEmpty()) {
            $this->command?->error('Seed dependencies are missing. Run the base application seeders first.');

            return;
        }

        $now = now();
        $startMonth = CarbonImmutable::now()->subMonths(59)->startOfMonth();
        $sales = [];

        for ($month = 0; $month < 60; $month++) {
            $period = $startMonth->addMonths($month);
            $seasonalFactor = 1 + (sin(($month % 12) / 12 * 2 * pi()) * 0.18);

            for ($record = 0; $record < 12; $record++) {
                $quantity = round((18 + (($month * 7 + $record * 11) % 38)) * $seasonalFactor, 2);
                $pricePerUnit = round(24500 + ($month * 42) + (($record % 4) * 175), 2);
                $totalAmount = round($quantity * $pricePerUnit, 2);
                $paymentStatus = (($month + $record) % 5 === 0) ? 'pending' : 'paid';
                $paidAmount = $paymentStatus === 'paid' ? $totalAmount : round($totalAmount * 0.45, 2);

                $sales[] = [
                    'sale_date' => $period->addDays(($record * 2) % 26)->toDateString(),
                    'farmer_id' => $farmerIds[($month * 12 + $record) % $farmerIds->count()],
                    'commodity_id' => $commodityIds[($month + $record) % $commodityIds->count()],
                    'depot_id' => $depotIds[($month + $record) % $depotIds->count()],
                    'zone_id' => $zoneIds[($month * 2 + $record) % $zoneIds->count()],
                    'distributor' => 'Regional distribution partner '.(($record % 6) + 1),
                    'quantity' => $quantity,
                    'price_per_unit' => $pricePerUnit,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $paidAmount,
                    'payment_status' => $paymentStatus,
                    'created_by' => $userIds[($month + $record) % $userIds->count()],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($sales, 50) as $chunk) {
            DB::table('erp_sales')->insert($chunk);
        }

        $expenses = [];
        $expenseCategories = ['Logistics', 'Warehouse operations', 'Field programs', 'Equipment maintenance', 'Staff development'];
        for ($month = 0; $month < 60; $month++) {
            $period = $startMonth->addMonths($month);
            for ($record = 0; $record < 3; $record++) {
                $amount = round(42000 + (($month * 1730 + $record * 6100) % 68000), 2);
                $expenses[] = [
                    'expense_date' => $period->addDays(5 + ($record * 7))->toDateString(),
                    'category' => $expenseCategories[($month + $record) % count($expenseCategories)],
                    'description' => 'Monthly operating expense for '.strtolower($expenseCategories[($month + $record) % count($expenseCategories)]),
                    'vendor' => 'Approved service provider '.(($month + $record) % 8 + 1),
                    'amount' => $amount,
                    'status' => (($month + $record) % 11 === 0) ? 'pending' : 'paid',
                    'notes' => 'Historical analytics sample record',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($expenses, 50) as $chunk) {
            DB::table('erp_expenses')->insert($chunk);
        }

        $attendance = [];
        $attendanceStart = CarbonImmutable::now()->subDays(180);
        foreach ($employees->take(20) as $employee) {
            for ($day = 0; $day < 180; $day++) {
                $date = $attendanceStart->addDays($day);
                $status = (($employee->id + $day) % 29 === 0) ? 'absent' : ((($employee->id + $day) % 17 === 0) ? 'late' : 'present');
                $attendance[] = [
                    'employee_id' => $employee->id,
                    'date' => $date->toDateString(),
                    'status' => $status,
                    'clock_in' => $status === 'absent' ? null : ($status === 'late' ? '09:18' : '08:00'),
                    'clock_out' => $status === 'absent' ? null : '17:00',
                    'notes' => 'Historical attendance sample record',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($attendance, 50) as $chunk) {
            DB::table('erp_attendance_records')->insertOrIgnore($chunk);
        }

        $activities = [];
        for ($index = 0; $index < 180; $index++) {
            $scheduledAt = CarbonImmutable::now()->subDays(180)->addDays($index);
            $status = $index % 9 === 0 ? 'pending' : 'completed';
            $activities[] = [
                'farmer_id' => $farmerIds[$index % $farmerIds->count()],
                'zone_id' => $zoneIds[$index % $zoneIds->count()],
                'assigned_employee_id' => $employees[$index % $employees->count()]->id,
                'activity_type' => ['farmer_verification', 'field_inspection', 'distribution_follow_up'][$index % 3],
                'scheduled_at' => $scheduledAt,
                'status' => $status,
                'inspection_notes' => $status === 'completed' ? 'Routine field inspection completed.' : null,
                'result' => $status === 'completed' ? 'No critical issues recorded.' : null,
                'completed_at' => $status === 'completed' ? $scheduledAt->addHours(3) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($activities, 50) as $chunk) {
            DB::table('erp_field_activities')->insert($chunk);
        }

        DB::table('erp_audit_events')->insert([
            'user_id' => $userIds->first(),
            'action' => 'seeded',
            'module' => 'predictive_dataset',
            'target_type' => 'analytics_dataset',
            'target_id' => 'historical-60-months',
            'payload' => json_encode([
                'sales' => count($sales),
                'expenses' => count($expenses),
                'attendance' => count($attendance),
                'field_activities' => count($activities),
            ], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->command?->info(sprintf('Added %d sales, %d expenses, %d attendance records, and %d field activities.', count($sales), count($expenses), count($attendance), count($activities)));
    }
}
