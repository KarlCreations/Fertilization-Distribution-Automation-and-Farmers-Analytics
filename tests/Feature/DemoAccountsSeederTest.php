<?php

use App\Models\User;
use Database\Seeders\AttendanceAndLeaveSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoAccountsSeeder;
use Database\Seeders\EmployeeSampleDataSeeder;
use Database\Seeders\ErpSampleDataSeeder;
use Database\Seeders\HrOperationsSeeder;
use Illuminate\Support\Facades\DB;

test('database and demo seeders do not create shared accounts outside local development', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    (new DemoAccountsSeeder)->run();
    (new DatabaseSeeder)->run();

    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    $this->assertDatabaseMissing('users', ['email' => 'inventory.staff@example.com']);
    $this->assertDatabaseMissing('users', ['email' => 'hr.employee@example.com']);
});

test('sample seeders do not overwrite operational data outside local development', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    $user = User::factory()->create(['role' => 'hr']);
    $employeeId = DB::table('erp_employees')->insertGetId([
        'user_id' => $user->id,
        'employee_code' => 'EMP-PROTECTED-001',
        'department' => 'HR & Workforce',
        'position' => 'HR Specialist',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $attendanceId = DB::table('erp_attendance_records')->insertGetId([
        'employee_id' => $employeeId,
        'date' => now()->toDateString(),
        'status' => 'present',
        'clock_in' => '08:00 AM',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $leaveId = DB::table('erp_leave_requests')->insertGetId([
        'employee_id' => $employeeId,
        'leave_type' => 'annual',
        'start_date' => now()->addDay()->toDateString(),
        'end_date' => now()->addDay()->toDateString(),
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $shiftId = DB::table('erp_shifts')->insertGetId([
        'employee_id' => $employeeId,
        'shift_type' => 'morning',
        'shift_date' => now()->toDateString(),
        'status' => 'scheduled',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ([
        new ErpSampleDataSeeder,
        new EmployeeSampleDataSeeder,
        new HrOperationsSeeder,
        new AttendanceAndLeaveSeeder,
    ] as $seeder) {
        $seeder->run();
    }

    $this->assertDatabaseHas('erp_employees', [
        'id' => $employeeId,
        'employee_code' => 'EMP-PROTECTED-001',
    ]);
    $this->assertDatabaseHas('erp_attendance_records', ['id' => $attendanceId]);
    $this->assertDatabaseHas('erp_leave_requests', ['id' => $leaveId]);
    $this->assertDatabaseHas('erp_shifts', ['id' => $shiftId]);
    $this->assertDatabaseMissing('users', ['email' => 's.jenkins@erp.org']);
    $this->assertDatabaseCount('erp_farmers', 0);
});
