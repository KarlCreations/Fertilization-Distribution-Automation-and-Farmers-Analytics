<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function scheduledEmployee(array $attributes = []): array
{
    $user = User::factory()->create(['role' => 'inventory_staff']);
    $employeeId = DB::table('erp_employees')->insertGetId(array_merge([
        'user_id' => $user->id,
        'employee_code' => 'EMP-'.fake()->unique()->numerify('####'),
        'department' => 'Inventory',
        'position' => 'Officer',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ], $attributes));
    DB::table('erp_shifts')->insert(['employee_id' => $employeeId, 'shift_type' => 'morning', 'shift_date' => now()->toDateString(), 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]);

    return [$user, $employeeId];
}

test('scheduled employee is clocked in on login without being required to submit a photo', function () {
    [$user, $employeeId] = scheduledEmployee();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('inventory-dashboard', absolute: false));
    $record = DB::table('erp_attendance_records')->where('employee_id', $employeeId)->whereDate('date', now()->toDateString())->first();
    expect($record)->not->toBeNull()
        ->and($record->clock_in)->not->toBeNull()
        ->and($record->clock_in_photo_path)->toBeNull();
    $this->actingAs($user)->get(route('inventory-dashboard'))->assertOk();
    $this->actingAs($user)->get(route('employee.attendance.create'))->assertInertia(fn (Assert $page) => $page->component('employee-attendance-check-in')->where('hasClockIn', true)->where('hasPhoto', false));
});

test('scheduled employee can add an attendance photo after login', function () {
    Storage::fake('local');
    [$user, $employeeId] = scheduledEmployee();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('inventory-dashboard', absolute: false));
    $clockIn = DB::table('erp_attendance_records')->where('employee_id', $employeeId)->value('clock_in');
    $this->actingAs($user)->post(route('employee.attendance.store'), [])->assertSessionHasErrors('photo');
    $jpeg = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAb/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAb/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCdA//Z');
    $this->actingAs($user)->post(route('employee.attendance.store'), ['photo' => UploadedFile::fake()->createWithContent('clock-in.jpg', $jpeg)])->assertRedirect(route('employee.attendance.create', absolute: false));
    $record = DB::table('erp_attendance_records')->where('employee_id', $employeeId)->first();
    expect($record->clock_in)->toBe($clockIn);
    Storage::disk('local')->assertExists($record->clock_in_photo_path);
    $this->actingAs($user)->get(route('inventory-dashboard'))->assertOk();
});

test('approved leave and rest days do not require clock-in', function () {
    [$leaveUser, $leaveEmployeeId] = scheduledEmployee();
    DB::table('erp_leave_requests')->insert(['employee_id' => $leaveEmployeeId, 'leave_type' => 'annual', 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString(), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);
    $this->actingAs($leaveUser)->get(route('inventory-dashboard'))->assertOk();

    $restUser = User::factory()->create(['role' => 'inventory_staff']);
    DB::table('erp_employees')->insert(['user_id' => $restUser->id, 'employee_code' => 'EMP-REST-1', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    $this->actingAs($restUser)->get(route('inventory-dashboard'))->assertOk();
});

test('clock-in photos are private to the employee and hr', function () {
    Storage::fake('local');
    [$employeeUser, $employeeId] = scheduledEmployee();
    Storage::disk('local')->put('attendance/clock-ins/proof.jpg', 'photo');
    $recordId = DB::table('erp_attendance_records')->insertGetId(['employee_id' => $employeeId, 'date' => now()->toDateString(), 'status' => 'present', 'clock_in' => '08:00 AM', 'clock_in_photo_path' => 'attendance/clock-ins/proof.jpg', 'created_at' => now(), 'updated_at' => now()]);
    $this->actingAs($employeeUser)->get(route('employee.attendance.photo', $recordId))->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'hr']))->get(route('employee.attendance.photo', $recordId))->assertOk();
    $this->actingAs(User::factory()->create(['role' => 'finance']))->get(route('employee.attendance.photo', $recordId))->assertForbidden();
});
