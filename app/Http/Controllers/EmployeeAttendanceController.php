<?php

namespace App\Http\Controllers;

use App\Services\AutomatedAttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeAttendanceController extends Controller
{
    public function create(Request $request): Response
    {
        $employee = $this->employeeFor($request);
        abort_unless($employee, 403);
        $today = now()->toDateString();
        $shift = DB::table('erp_shifts')
            ->where('employee_id', $employee->id)
            ->whereDate('shift_date', $today)
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('id')
            ->first(['shift_type']);
        $leave = DB::table('erp_leave_requests')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->exists();
        $attendance = DB::table('erp_attendance_records')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first(['clock_in', 'clock_out', 'clock_in_photo_path']);
        $session = DB::table('erp_attendance_sessions')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->orderByDesc('session_number')
            ->first(['session_number', 'clock_in', 'clock_out', 'clock_in_photo_path']);
        $currentSession = $session ?? $attendance;

        return Inertia::render('employee-attendance-check-in', [
            'employee' => ['name' => $request->user()->name, 'code' => $employee->employee_code],
            'date' => $today,
            'dashboardUrl' => $this->dashboardUrlFor($request),
            'clockIn' => $currentSession->clock_in ?? null,
            'clockOut' => $currentSession->clock_out ?? null,
            'sessionNumber' => (int) ($session->session_number ?? 1),
            'hasClockIn' => filled($currentSession->clock_in ?? null),
            'hasClockOut' => filled($currentSession->clock_out ?? null),
            'hasShift' => (bool) $shift,
            'onLeave' => $leave,
            'hasPhoto' => filled($currentSession->clock_in_photo_path ?? null),
        ]);
    }

    public function clock(Request $request, AutomatedAttendanceService $attendanceService): RedirectResponse
    {
        $employee = $this->employeeFor($request);
        abort_unless($employee, 403);
        $validated = $request->validate(['action' => ['required', 'in:clock_in,clock_out']]);
        $today = now()->toDateString();

        if ($validated['action'] === 'clock_in') {
            $hasShift = DB::table('erp_shifts')
                ->where('employee_id', $employee->id)
                ->whereDate('shift_date', $today)
                ->where('status', '!=', 'cancelled')
                ->exists();
            $onLeave = DB::table('erp_leave_requests')
                ->where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->exists();

            if (! $hasShift || $onLeave) {
                throw ValidationException::withMessages(['action' => 'You need a scheduled shift and must not be on approved leave to clock in.']);
            }
        }

        $result = $attendanceService->clockEmployee((int) $employee->id, $today, $validated['action']);
        if (! $result['ok']) {
            throw ValidationException::withMessages(['action' => $result['message']]);
        }

        return back()->with('success', $result['message']);
    }

    public function store(Request $request, AutomatedAttendanceService $attendanceService): RedirectResponse
    {
        $employee = $this->employeeFor($request);
        abort_unless($employee, 403);
        $validated = $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $today = now()->toDateString();
        $shift = DB::table('erp_shifts')->where('employee_id', $employee->id)->whereDate('shift_date', $today)->where('status', '!=', 'cancelled')->exists();
        $leave = DB::table('erp_leave_requests')->where('employee_id', $employee->id)->where('status', 'approved')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->exists();
        if (! $shift || $leave) {
            return redirect()->route('dashboard');
        }
        $attendance = DB::table('erp_attendance_records')->where('employee_id', $employee->id)->whereDate('date', $today)->first();
        if (! filled($attendance->clock_in ?? null)) {
            $clock = $attendanceService->clockEmployee((int) $employee->id, $today, 'clock_in');
            if (! $clock['ok']) {
                throw ValidationException::withMessages(['photo' => $clock['message']]);
            }
        }

        $session = DB::table('erp_attendance_sessions')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->orderByDesc('session_number')
            ->first();

        if (! $session || filled($session->clock_in_photo_path)) {
            throw ValidationException::withMessages(['photo' => 'This attendance session already has a photo or has not been started.']);
        }

        $path = $validated['photo']->store('attendance/clock-ins', 'local');
        DB::transaction(function () use ($session, $employee, $today, $path): void {
            DB::table('erp_attendance_sessions')->where('id', $session->id)->update([
                'clock_in_photo_path' => $path,
                'updated_at' => now(),
            ]);
            DB::table('erp_attendance_records')->where('employee_id', $employee->id)->whereDate('date', $today)->update([
                'clock_in_photo_path' => $path,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('employee.attendance.create')->with('success', 'Attendance photo saved.');
    }

    public function photo(Request $request, int $record): BinaryFileResponse
    {
        $row = DB::table('erp_attendance_records')->join('erp_employees', 'erp_employees.id', '=', 'erp_attendance_records.employee_id')->where('erp_attendance_records.id', $record)->first(['erp_attendance_records.clock_in_photo_path', 'erp_employees.user_id']);
        abort_unless($row && (
            (int) $request->user()->id === (int) $row->user_id
            || in_array($request->user()->role, ['hr', 'hr_employee'], true)
        ), 403);
        abort_unless($row->clock_in_photo_path && Storage::disk('local')->exists($row->clock_in_photo_path), 404);

        return response()->file(Storage::disk('local')->path($row->clock_in_photo_path), ['Cache-Control' => 'private, no-store']);
    }

    private function employeeFor(Request $request): ?object
    {
        return DB::table('erp_employees')->where('user_id', $request->user()->id)->where('is_active', true)->first(['id', 'employee_code']);
    }

    private function dashboardUrlFor(Request $request): string
    {
        $routeName = match ($request->user()->role) {
            'farmer' => 'farmer-dashboard',
            'subsidy', 'subsidy_staff' => 'farmer-management-dashboard',
            'field_operations', 'field_operations_staff' => 'field-operations-dashboard',
            'inventory', 'inventory_staff' => 'inventory-dashboard',
            'sales', 'sales_staff' => 'sales-dashboard',
            'finance', 'finance_staff' => 'finance-dashboard',
            'hr', 'hr_employee' => 'hr-dashboard',
            default => 'dashboard',
        };

        return route($routeName, absolute: false);
    }
}
