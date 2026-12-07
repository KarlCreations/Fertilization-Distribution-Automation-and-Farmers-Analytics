<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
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
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        if ($user && in_array($user->role, ['hr', 'hr_employee'], true)) {
            $user->last_login_at = now();
            $user->save();
        }

        $request->session()->regenerate();

        return redirect($this->dashboardRouteFor($request));
    }

    private function dashboardRouteFor(Request $request): string
    {
        return match ($request->user()?->role) {
            null => route('profile.edit', absolute: false),
            'subsidy', 'subsidy_staff', 'field_operations', 'field_operations_staff' => route('farmer-management-dashboard', absolute: false),
            'inventory', 'inventory_staff' => route('inventory-dashboard', absolute: false),
            'sales', 'sales_staff' => route('sales-dashboard', absolute: false),
            'finance', 'finance_staff' => route('finance-dashboard', absolute: false),
            'hr', 'hr_employee' => route('hr-dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };
    }

    /**
     * Demo credentials for the "Development quick access" buttons on the login page.
     *
     * Only shared in the local environment so real deployments never ship them.
     *
     * @return array<int, array{label: string, email: string, password: string}>
     */
    private function demoAccounts(): array
    {
        if (! app()->environment('local')) {
            return [];
        }

        return DemoAccountsSeeder::quickAccess();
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
