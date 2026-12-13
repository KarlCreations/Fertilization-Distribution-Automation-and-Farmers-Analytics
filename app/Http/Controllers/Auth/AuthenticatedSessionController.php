<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AutomatedAttendanceService;
use Database\Seeders\DevelopmentQuickAccessSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): SymfonyResponse
    {
        $status = $request->session()->get('status');

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $response = Inertia::render('auth/login', [
            'canResetPassword' => Route::has('password.request'),
            'developmentAccounts' => app()->environment('local')
                ? collect($this->developmentAccounts())->map(fn (array $account, string $key): array => [
                    'key' => $key,
                    'label' => $account['label'],
                ])->values()
                : [],
            'status' => $status,
            'demoAccounts' => $this->demoAccounts(),
        ])->toResponse($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, AutomatedAttendanceService $attendanceService): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();
        $this->recordLoginAttendance($user, $attendanceService);

        if ($user && in_array($user->role, ['hr', 'hr_employee'], true)) {
            $user->last_login_at = now();
            $user->save();
        }

        $request->session()->regenerate();

        return redirect($this->dashboardRouteFor($user));
    }

    /**
     * Sign in to a seeded local development account.
     */
    public function developmentQuickLogin(Request $request, AutomatedAttendanceService $attendanceService): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $accounts = collect(DevelopmentQuickAccessSeeder::quickAccess())->keyBy('role');
        $validated = $request->validate([
            'account' => ['required', 'string', Rule::in($accounts->keys()->all())],
        ]);
        $account = $accounts->get($validated['account']);

        $user = User::updateOrCreate(
            ['email' => $account['email']],
            [
                'name' => $account['label'],
                'role' => $account['role'],
                'password' => $account['password'],
                'email_verified_at' => now(),
            ],
        );

        if ($account['role'] === 'farmer') {
            $farmerId = DB::table('erp_farmers')
                ->where('national_id', 'DEMO-QUICK-'.$user->id)
                ->value('id');

            if (! $farmerId) {
                $farmerId = DB::table('erp_farmers')->insertGetId([
                    'national_id' => 'DEMO-QUICK-'.$user->id,
                    'full_name' => $user->name,
                    'status' => 'pending_verification',
                    'biometric_verified' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $user->forceFill(['farmer_id' => $farmerId])->save();
        }

        if ($account['role'] === 'sales') {
            $employeeId = DB::table('erp_employees')->where('user_id', $user->id)->value('id');
            if (! $employeeId) {
                $employeeId = DB::table('erp_employees')->insertGetId([
                    'user_id' => $user->id,
                    'employee_code' => 'EMP-SLS-DEMO',
                    'department' => 'Sales & Trade',
                    'position' => 'Sales Staff',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('erp_shifts')->updateOrInsert(
                ['employee_id' => $employeeId, 'shift_date' => now()->toDateString()],
                ['shift_type' => 'morning', 'status' => 'scheduled', 'updated_at' => now(), 'created_at' => now()],
            );
        }

        Auth::guard('web')->login($user);
        $this->recordLoginAttendance($user, $attendanceService);
        $request->session()->regenerate();

        return redirect($this->dashboardRouteFor($user));
    }

    /**
     * @return array<string, array{label: string, name: string, email: string, role: string}>
     */
    private function developmentAccounts(): array
    {
        return [
            'finance' => ['label' => 'Finance dashboard', 'name' => 'Finance Staff', 'email' => 'finance.staff@example.com', 'role' => 'finance'],
            'executive' => ['label' => 'Executive overview', 'name' => 'Executive', 'email' => 'test@example.com', 'role' => 'executive'],
            'inventory' => ['label' => 'Inventory staff', 'name' => 'Inventory Staff', 'email' => 'inventory.staff@example.com', 'role' => 'inventory'],
            'sales' => ['label' => 'Sales staff', 'name' => 'Sales Staff', 'email' => 'sales.staff@example.com', 'role' => 'sales'],
            'hr' => ['label' => 'HR employee', 'name' => 'HR Employee', 'email' => 'hr.employee@example.com', 'role' => 'hr'],
            'subsidy' => ['label' => 'Subsidy staff', 'name' => 'Subsidy Staff', 'email' => 'subsidy.staff@example.com', 'role' => 'subsidy'],
            'field_operations' => ['label' => 'Field operations supervisor', 'name' => 'Field Operations Supervisor', 'email' => 'field.operations@example.com', 'role' => 'field_operations'],
            'farmer' => ['label' => 'Farmer demo', 'name' => 'Farmer Demo', 'email' => 'farmer@example.com', 'role' => 'farmer'],
        ];
    }

    private function dashboardRouteFor(?User $user): string
    {
        if ($user?->role === null) {
            return route('profile.edit', absolute: false);
        }

        $allowedDashboards = match ($user?->role) {
            'farmer' => ['farmer-dashboard'],
            'subsidy', 'subsidy_staff' => ['farmer-management-dashboard', 'farmer-registry'],
            'field_operations', 'field_operations_staff' => ['field-operations-dashboard', 'field-activities.index'],
            'inventory', 'inventory_staff' => ['inventory-dashboard'],
            'sales', 'sales_staff' => ['sales-dashboard', 'sales-commodities'],
            'finance', 'finance_staff' => ['finance-dashboard', 'finance-impact'],
            'hr', 'hr_employee' => ['hr-dashboard', 'hr-workforce'],
            default => [],
        };
        $preferredDashboard = data_get($user?->preferences, 'default_dashboard');

        if (is_string($preferredDashboard) && in_array($preferredDashboard, $allowedDashboards, true)) {
            return route($preferredDashboard, absolute: false);
        }

        return match ($user?->role) {
            'farmer' => route('farmer-dashboard', absolute: false),
            'subsidy', 'subsidy_staff' => route('farmer-management-dashboard', absolute: false),
            'field_operations', 'field_operations_staff' => route('field-operations-dashboard', absolute: false),
            'inventory', 'inventory_staff' => route('inventory-dashboard', absolute: false),
            'sales', 'sales_staff' => route('sales-dashboard', absolute: false),
            'finance', 'finance_staff' => route('finance-dashboard', absolute: false),
            'hr', 'hr_employee' => route('hr-dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };
    }

    private function recordLoginAttendance(?User $user, AutomatedAttendanceService $attendanceService): void
    {
        if (! $user) {
            return;
        }

        $employee = DB::table('erp_employees')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first(['id']);

        if (! $employee) {
            return;
        }

        $today = now()->toDateString();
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
        $attendance = DB::table('erp_attendance_records')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first(['clock_in']);

        if ($hasShift && ! $onLeave && ! filled($attendance->clock_in ?? null)) {
            $attendanceService->clockEmployee((int) $employee->id, $today, 'clock_in');
        }
    }

    /**
     * Demo credentials for the development quick-access buttons.
     *
     * @return list<array{label: string, email: string, password: string}>
     */
    private function demoAccounts(): array
    {
        if (! app()->environment('local')) {
            return [];
        }

        return DevelopmentQuickAccessSeeder::quickAccess();
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
