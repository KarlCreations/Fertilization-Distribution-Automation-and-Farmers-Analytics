<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page from the hr workforce page', function () {
    $this->get('/hr-workforce')->assertRedirect('/login');
});

test('users without an hr role cannot open the hr workforce page', function () {
    $this->actingAs(User::factory()->create(['role' => 'inventory']));

    $this->get('/hr-workforce')->assertForbidden();
});

test('adding an existing employee email returns a validation error instead of violating the unique constraint', function () {
    $this->actingAs(User::factory()->create(['role' => 'hr']));

    $employeeUser = User::factory()->create(['email' => 'existing.employee@example.com']);
    DB::table('erp_employees')->insert([
        'user_id' => $employeeUser->id,
        'employee_code' => 'EMP-EXISTING-001',
        'department' => 'Sales & Trade',
        'position' => 'Field Inspection Officer',
        'is_active' => true,
    ]);

    $this->from('/hr-workforce')
        ->post(route('hr.employees.store'), [
            'name' => $employeeUser->name,
            'email' => $employeeUser->email,
            'employee_code' => 'EMP-DUPLICATE-001',
            'department' => 'Sales & Trade',
            'position' => 'Field Inspection Officer',
            'is_active' => true,
        ])
        ->assertRedirect('/hr-workforce')
        ->assertSessionHasErrors([
            'email' => 'This Gmail/user is already registered as an employee.',
        ]);

    $this->assertDatabaseCount('erp_employees', 1);
});

test('adding an existing user without an employee profile reuses that user account', function () {
    $this->actingAs(User::factory()->create(['role' => 'hr']));

    $employeeUser = User::factory()->create(['email' => 'new.employee@example.com']);

    $this->post(route('hr.employees.store'), [
        'name' => $employeeUser->name,
        'email' => $employeeUser->email,
        'employee_code' => 'EMP-NEW-001',
        'department' => 'Sales & Trade',
        'position' => 'Field Inspection Officer',
        'is_active' => true,
    ])
        ->assertSessionHas('success', "Employee {$employeeUser->name} added successfully.");

    $this->assertDatabaseHas('erp_employees', [
        'user_id' => $employeeUser->id,
        'employee_code' => 'EMP-NEW-001',
    ]);
});

test('new employee accounts receive a password setup link and no default workspace role', function () {
    Notification::fake();
    $this->actingAs(User::factory()->create(['role' => 'hr']));

    $this->post(route('hr.employees.store'), [
        'name' => 'New Workforce Member',
        'email' => 'new.workforce@example.com',
        'employee_code' => 'EMP-SETUP-001',
        'department' => 'Field Operations',
        'position' => 'Officer',
        'is_active' => true,
    ])->assertSessionHas('success', 'Employee New Workforce Member added. A password setup link was sent to new.workforce@example.com; assign an access role before they use the system.');

    $employeeUser = User::where('email', 'new.workforce@example.com')->firstOrFail();

    expect($employeeUser->role)->toBeNull()
        ->and(Hash::check('password123', $employeeUser->password))->toBeFalse();

    Notification::assertSentTo($employeeUser, ResetPassword::class);
});

test('shift scheduling rejects unsupported shift types', function () {
    $this->actingAs(User::factory()->create(['role' => 'hr']));

    $employeeUser = User::factory()->create();
    $employeeId = DB::table('erp_employees')->insertGetId([
        'user_id' => $employeeUser->id,
        'employee_code' => 'EMP-SHIFT-INVALID',
        'department' => 'Field Operations',
        'position' => 'Officer',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->post(route('hr.shifts.store'), [
        'employee_id' => $employeeId,
        'shift_type' => 'overnight',
        'shift_date' => '2026-10-07',
    ])->assertSessionHasErrors('shift_type');

    $this->assertDatabaseCount('erp_shifts', 0);
});

test('hr employees see workforce metrics computed from real database data', function () {
    $this->actingAs(User::factory()->create(['role' => 'hr_employee']));

    $regionId = DB::table('erp_regions')->insertGetId([
        'code' => 'REG-TEST',
        'name' => 'Test Region',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $zoneId = DB::table('erp_zones')->insertGetId([
        'region_id' => $regionId,
        'zone_number' => 1,
        'name' => 'Test Zone',
    ]);

    $employees = [
        ['role' => 'field_operations', 'is_active' => true, 'zone_id' => $zoneId],
        ['role' => 'inventory', 'is_active' => true, 'zone_id' => null],
        ['role' => 'sales', 'is_active' => false, 'zone_id' => null],
    ];

    foreach ($employees as $index => $employee) {
        DB::table('erp_employees')->insert([
            'user_id' => User::factory()->create(['role' => $employee['role']])->id,
            'employee_code' => sprintf('EMP-TEST-%03d', $index + 1),
            'department' => 'HR & Workforce',
            'position' => 'Test Specialist',
            'zone_id' => $employee['zone_id'],
            'is_active' => $employee['is_active'],
        ]);
    }

    DB::table('erp_audit_events')->insert([
        [
            'action' => 'EMPLOYEE_ADDED',
            'module' => 'hr',
            'target_type' => 'Employee',
            'target_id' => 'EMP-TEST-001',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'action' => 'COMPLIANCE_VERIFIED',
            'module' => 'hr',
            'target_type' => 'Audit',
            'target_id' => 'CMP-001',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'action' => 'STOCK_ADJUSTED',
            'module' => 'inventory',
            'target_type' => 'StockLevel',
            'target_id' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->get('/hr-workforce')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('hr-workforce')
            ->where('workforceMetrics.activeWorkforce', 2)
            ->where('workforceMetrics.totalWorkforce', 3)
            ->where('workforceMetrics.fieldDispatch', 1)
            ->where('workforceMetrics.workforceReadiness', 33.3)
            ->where('workforceMetrics.complianceRecords', 2)
            ->has('employees', 3)
            ->where('departmentBreakdown.0.department', 'HR & Workforce')
            ->where('departmentBreakdown.0.total', 3)
            ->where('departmentBreakdown.0.active', 2)
            ->has('zones', 1)
            ->has('timelineEvents', 2)
        );
});

test('workforce employee details include aggregated attendance and the latest shift and leave requests', function () {
    $this->actingAs(User::factory()->create(['role' => 'hr']));

    $user = User::factory()->create(['name' => 'Avery Workforce']);
    $employeeId = DB::table('erp_employees')->insertGetId([
        'user_id' => $user->id,
        'employee_code' => 'EMP-WORKFORCE-001',
        'department' => 'Field Operations',
        'position' => 'Officer',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('erp_attendance_records')->insert([
        [
            'employee_id' => $employeeId,
            'date' => '2026-10-06',
            'status' => 'present',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'employee_id' => $employeeId,
            'date' => '2026-10-07',
            'status' => 'present',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'employee_id' => $employeeId,
            'date' => '2026-10-08',
            'status' => 'late',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'employee_id' => $employeeId,
            'date' => '2026-10-09',
            'status' => 'absent',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'employee_id' => $employeeId,
            'date' => '2026-10-10',
            'status' => 'on_leave',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    DB::table('erp_shifts')->insert([
        [
            'employee_id' => $employeeId,
            'shift_type' => 'morning',
            'shift_date' => '2026-10-06',
            'status' => 'completed',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'employee_id' => $employeeId,
            'shift_type' => 'afternoon',
            'shift_date' => '2026-10-07',
            'status' => 'scheduled',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    DB::table('erp_leave_requests')->insert([
        [
            'employee_id' => $employeeId,
            'leave_type' => 'annual',
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-11',
            'status' => 'approved',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ],
        [
            'employee_id' => $employeeId,
            'leave_type' => 'sick',
            'start_date' => '2026-10-12',
            'end_date' => '2026-10-12',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->get(route('hr-workforce'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('hr-workforce')
            ->where('employees.0.employee_code', 'EMP-WORKFORCE-001')
            ->where('employees.0.attendance_summary.present', 2)
            ->where('employees.0.attendance_summary.late', 1)
            ->where('employees.0.attendance_summary.absent', 1)
            ->where('employees.0.attendance_summary.on_leave', 1)
            ->where('employees.0.assigned_shift.shift_type', 'afternoon')
            ->where('employees.0.leave_requests.0.leave_type', 'sick')
            ->has('employees.0.leave_requests', 2)
        );
});
