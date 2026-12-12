<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeAttendanceCheckin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $employee = $user ? DB::table('erp_employees')->where('user_id', $user->id)->where('is_active', true)->first(['id']) : null;
        if (! $employee || $request->routeIs('employee.attendance.*')) {
            return $next($request);
        }

        $today = now()->toDateString();
        $hasShift = DB::table('erp_shifts')->where('employee_id', $employee->id)->whereDate('shift_date', $today)->where('status', '!=', 'cancelled')->exists();
        $onApprovedLeave = DB::table('erp_leave_requests')->where('employee_id', $employee->id)->where('status', 'approved')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->exists();
        if (! $hasShift || $onApprovedLeave) {
            return $next($request);
        }

        $attendance = DB::table('erp_attendance_records')->where('employee_id', $employee->id)->whereDate('date', $today)->first(['clock_in']);
        if ($attendance && filled($attendance->clock_in)) {
            return $next($request);
        }

        return redirect()->route('employee.attendance.create');
    }
}
