<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceNotificationFeed;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');
        $user = $request->user();
        $employeeRequests = $user?->id && Schema::hasTable('erp_leave_requests')
            ? DB::table('erp_leave_requests')->join('erp_employees', 'erp_employees.id', '=', 'erp_leave_requests.employee_id')->where('erp_employees.user_id', $user->id)->latest('erp_leave_requests.created_at')->limit(8)->get(['erp_leave_requests.id', 'erp_leave_requests.leave_type as request_type', 'erp_leave_requests.start_date', 'erp_leave_requests.end_date', 'erp_leave_requests.reason', 'erp_leave_requests.status'])
            : collect();

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user === null ? null : [...$user->toArray(), 'avatar' => $user->avatar],
            ],
            'employeeRequests' => $employeeRequests,
            'notifications' => fn (): array => app(WorkspaceNotificationFeed::class)->forUser($request->user()),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'hrWorkspace' => fn () => $this->hrWorkspaceData($request),
        ]);
    }

    /**
     * Share HR-specific notifications and search shortcuts only for HR roles.
     *
     * @return array{employees: list<array<string, mixed>>, notifications: list<array<string, mixed>>}|null
     */
    private function hrWorkspaceData(Request $request): ?array
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['hr', 'hr_employee'], true)) {
            return null;
        }

        if (! Schema::hasTable('erp_employees')) {
            return ['employees' => [], 'notifications' => []];
        }

        $employees = DB::table('erp_employees')
            ->join('users', 'users.id', '=', 'erp_employees.user_id')
            ->orderBy('users.name')
            ->limit(50)
            ->get([
                'erp_employees.id',
                'erp_employees.employee_code',
                'erp_employees.department',
                'erp_employees.position',
                'users.name',
            ])
            ->map(fn (object $emp): array => (array) $emp)
            ->all();

        $prefs = Schema::hasTable('hr_notification_preferences')
            ? DB::table('hr_notification_preferences')->where('user_id', $user->id)->first()
            : null;

        $allowLeave = $prefs ? (bool) $prefs->leave_alerts : true;
        $allowAttendance = $prefs ? (bool) $prefs->attendance_alerts : true;
        $allowShifts = $prefs ? (bool) $prefs->shift_alerts : true;
        $allowEmployees = $prefs ? (bool) $prefs->employee_updates : true;

        $notifications = [];

        if ($allowLeave && Schema::hasTable('erp_leave_requests')) {
            $pendingLeaves = DB::table('erp_leave_requests')
                ->join('erp_employees', 'erp_employees.id', '=', 'erp_leave_requests.employee_id')
                ->join('users', 'users.id', '=', 'erp_employees.user_id')
                ->where('erp_leave_requests.status', 'pending')
                ->orderByDesc('erp_leave_requests.created_at')
                ->limit(4)
                ->get([
                    'erp_leave_requests.id',
                    'erp_leave_requests.leave_type',
                    'erp_leave_requests.start_date',
                    'erp_leave_requests.end_date',
                    'erp_leave_requests.created_at',
                    'users.name as employee_name',
                ]);

            foreach ($pendingLeaves as $leave) {
                $notifications[] = [
                    'id' => "leave-{$leave->id}",
                    'title' => "Pending {$leave->leave_type} leave request",
                    'description' => "{$leave->employee_name} ({$leave->start_date} to {$leave->end_date})",
                    'time' => $leave->created_at ? Carbon::parse($leave->created_at)->diffForHumans() : 'Pending',
                    'type' => 'warning',
                    'href' => route('hr-attendance-leave', ['tab' => 'leaves']),
                ];
            }
        }

        if ($allowAttendance && Schema::hasTable('erp_attendance_records')) {
            $today = now()->toDateString();
            $alerts = DB::table('erp_attendance_records')
                ->join('erp_employees', 'erp_employees.id', '=', 'erp_attendance_records.employee_id')
                ->join('users', 'users.id', '=', 'erp_employees.user_id')
                ->whereDate('erp_attendance_records.date', $today)
                ->whereIn('erp_attendance_records.status', ['late', 'absent'])
                ->orderByDesc('erp_attendance_records.updated_at')
                ->limit(3)
                ->get([
                    'erp_attendance_records.id',
                    'erp_attendance_records.status',
                    'erp_attendance_records.clock_in',
                    'erp_attendance_records.updated_at',
                    'users.name as employee_name',
                ]);

            foreach ($alerts as $alert) {
                $statusLabel = ucfirst(str_replace('_', ' ', $alert->status));
                $detail = $alert->clock_in ? "Clocked in at {$alert->clock_in}" : 'Marked absent today';
                $notifications[] = [
                    'id' => "att-{$alert->id}",
                    'title' => "Attendance alert: {$alert->employee_name} ({$statusLabel})",
                    'description' => $detail,
                    'time' => $alert->updated_at ? Carbon::parse($alert->updated_at)->diffForHumans() : 'Today',
                    'type' => 'warning',
                    'href' => route('hr-attendance-leave', ['tab' => 'attendance']),
                ];
            }
        }

        if ($allowShifts && Schema::hasTable('erp_shifts')) {
            $shifts = DB::table('erp_shifts')
                ->join('erp_employees', 'erp_employees.id', '=', 'erp_shifts.employee_id')
                ->join('users', 'users.id', '=', 'erp_employees.user_id')
                ->where('erp_shifts.shift_date', '>=', now()->toDateString())
                ->where('erp_shifts.status', '!=', 'cancelled')
                ->orderBy('erp_shifts.shift_date')
                ->limit(3)
                ->get([
                    'erp_shifts.id',
                    'erp_shifts.shift_type',
                    'erp_shifts.shift_date',
                    'users.name as employee_name',
                ]);

            foreach ($shifts as $shift) {
                $shiftLabel = ucwords(str_replace('_', ' ', $shift->shift_type));
                $notifications[] = [
                    'id' => "shift-{$shift->id}",
                    'title' => "Scheduled shift: {$shift->employee_name}",
                    'description' => "{$shiftLabel} shift on {$shift->shift_date}",
                    'time' => $shift->shift_date,
                    'type' => 'success',
                    'href' => route('hr-workforce'),
                ];
            }
        }

        if ($allowEmployees && Schema::hasTable('erp_audit_events')) {
            $events = DB::table('erp_audit_events')
                ->where('module', 'hr')
                ->whereIn('action', ['EMPLOYEE_ADDED', 'EMPLOYEE_UPDATED', 'EMPLOYEE_DEACTIVATED', 'EMPLOYEE_REACTIVATED'])
                ->orderByDesc('id')
                ->limit(3)
                ->get(['id', 'action', 'target_id', 'created_at']);

            foreach ($events as $event) {
                $notifications[] = [
                    'id' => "audit-{$event->id}",
                    'title' => ucwords(strtolower(str_replace('_', ' ', $event->action))),
                    'description' => "Employee reference: {$event->target_id}",
                    'time' => $event->created_at ? Carbon::parse($event->created_at)->diffForHumans() : 'Recent',
                    'type' => 'info',
                    'href' => route('hr-workforce'),
                ];
            }
        }

        return [
            'employees' => $employees,
            'notifications' => array_slice($notifications, 0, 10),
        ];
    }
}
