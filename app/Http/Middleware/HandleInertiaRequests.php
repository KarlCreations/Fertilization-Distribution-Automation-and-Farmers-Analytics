<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceNotificationFeed;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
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
        ]);
    }
}
