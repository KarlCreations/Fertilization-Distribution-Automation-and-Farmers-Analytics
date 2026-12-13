<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FieldActivityController extends Controller
{
    public function index(Request $request)
    {
        $canManageAssignments = $this->canManageAssignments($request);
        $period = $request->string('period', 'week')->toString() === 'month' ? 'month' : 'week';
        $today = now('Asia/Manila');
        $periodStart = $period === 'month' ? $today->copy()->startOfMonth()->toDateString() : $today->copy()->startOfWeek()->toDateString();
        $periodEnd = $period === 'month' ? $today->copy()->endOfMonth()->toDateString() : $today->copy()->endOfWeek()->toDateString();
        $employeeId = DB::table('erp_employees')->where('user_id', $request->user()->id)->value('id');

        $activities = DB::table('erp_field_activities')
            ->join(
                'erp_farmers',
                'erp_farmers.id',
                '=',
                'erp_field_activities.farmer_id'
            )
            ->leftJoin(
                'erp_zones',
                'erp_zones.id',
                '=',
                'erp_field_activities.zone_id'
            )
            ->leftJoin(
                'erp_employees',
                'erp_employees.id',
                '=',
                'erp_field_activities.assigned_employee_id'
            )
            ->leftJoin(
                'users',
                'users.id',
                '=',
                'erp_employees.user_id'
            )
            ->when(! $canManageAssignments, function ($query) use ($employeeId) {
                if ($employeeId === null) {
                    return $query->whereRaw('1 = 0');
                }

                return $query->where('erp_field_activities.assigned_employee_id', $employeeId);
            })
            ->where(function ($query) use ($periodStart, $periodEnd, $canManageAssignments): void {
                $query
                    ->whereDate('erp_field_activities.scheduled_at', '>=', $periodStart)
                    ->whereDate('erp_field_activities.scheduled_at', '<=', $periodEnd)
                    ->orWhereNull('erp_field_activities.scheduled_at');

                if (! $canManageAssignments) {
                    $query->orWhereIn('erp_field_activities.status', ['pending', 'in_progress']);
                }
            })
            ->orderByRaw('CASE WHEN erp_field_activities.scheduled_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('erp_field_activities.scheduled_at')
            ->get([
                'erp_field_activities.id',
                'erp_field_activities.farmer_id',
                'erp_farmers.full_name as farmer_name',
                'erp_farmers.national_id',
                'erp_zones.name as zone_name',
                'erp_field_activities.assigned_employee_id',
                'users.name as assigned_employee_name',
                'erp_field_activities.activity_type',
                'erp_field_activities.lot_title',
                'erp_field_activities.farm_photo_path',
                'erp_field_activities.crop_type',
                'erp_field_activities.farm_area_hectares',
                'erp_field_activities.farm_latitude',
                'erp_field_activities.farm_longitude',
                'erp_field_activities.scheduled_at',
                'erp_field_activities.status',
                'erp_field_activities.inspection_notes',
                'erp_field_activities.result',
                'erp_field_activities.season_progress',
                'erp_field_activities.completed_at',
            ]);

        $farmers = DB::table('erp_farmers')
            ->orderBy('full_name')
            ->limit(200)
            ->get(['id', 'full_name', 'national_id', 'zone_id']);

        $employees = DB::table('erp_employees')
            ->join('users', 'users.id', '=', 'erp_employees.user_id')
            ->whereIn('users.role', ['field_operations', 'field_operations_staff'])
            ->orderBy('users.name')
            ->get([
                'erp_employees.id',
                'users.name',
                'users.role',
                'erp_employees.zone_id',
                'erp_employees.is_active',
            ]);

        $editRequests = Schema::hasTable('erp_field_activity_edit_requests')
            ? DB::table('erp_field_activity_edit_requests')
                ->join('users', 'users.id', '=', 'erp_field_activity_edit_requests.requested_by')
                ->when(
                    ! in_array($request->user()->role, ['subsidy', 'subsidy_staff', 'field_operations'], true),
                    fn ($query) => $query->where('erp_field_activity_edit_requests.requested_by', $request->user()->id),
                )
                ->latest('erp_field_activity_edit_requests.id')
                ->limit(100)
                ->get([
                    'erp_field_activity_edit_requests.id',
                    'erp_field_activity_edit_requests.activity_id',
                    'erp_field_activity_edit_requests.inspection_notes',
                    'erp_field_activity_edit_requests.result',
                    'erp_field_activity_edit_requests.season_progress',
                    'erp_field_activity_edit_requests.status',
                    'erp_field_activity_edit_requests.requested_by',
                    'users.name as requested_by_name',
                ])
            : collect();

        return Inertia::render('field-activities', [
            'activities' => $activities,
            'farmers' => $farmers,
            'employees' => $employees,
            'canManageAssignments' => $canManageAssignments,
            'canUpdateActivities' => $request->user()->role === 'field_operations_staff',
            'period' => $period,
            'editRequests' => $editRequests,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->canManageAssignments($request), 403);

        $validated = $request->validate([
            'farmer_id' => [
                'required',
                'integer',
                Rule::exists('erp_farmers', 'id'),
            ],
            'zone_id' => [
                'nullable',
                'integer',
                Rule::exists('erp_zones', 'id'),
            ],
            'assigned_employee_id' => [
                'nullable',
                'integer',
                Rule::exists('erp_employees', 'id')
                    ->where('is_active', true),
            ],
            'activity_type' => [
                'required',
                Rule::in(['farmer_verification', 'farm_inspection', 'field_visit']),
            ],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        if (empty($validated['zone_id'])) {
            $validated['zone_id'] = DB::table('erp_farmers')
                ->where('id', $validated['farmer_id'])
                ->value('zone_id');
        }

        if (! empty($validated['assigned_employee_id'])) {
            $isFieldOperationsEmployee = DB::table('erp_employees')
                ->join('users', 'users.id', '=', 'erp_employees.user_id')
                ->where('erp_employees.id', $validated['assigned_employee_id'])
                ->whereIn('users.role', ['field_operations', 'field_operations_staff'])
                ->exists();

            if (! $isFieldOperationsEmployee) {
                throw ValidationException::withMessages([
                    'assigned_employee_id' => 'Only Field Operations employees can be assigned to field activities.',
                ]);
            }
        }

        DB::table('erp_field_activities')->insert([
            'farmer_id' => $validated['farmer_id'],
            'zone_id' => $validated['zone_id'] ?? null,
            'assigned_employee_id' => $validated['assigned_employee_id'] ?? null,
            'activity_type' => $validated['activity_type'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Field activity scheduled successfully.');
    }

    public function update(Request $request, int $activity)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['pending', 'in_progress', 'completed', 'cancelled']),
            ],
            'inspection_notes' => ['nullable', 'string', 'max:5000'],
            'result' => ['nullable', 'string', 'max:5000'],
            'season_progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'lot_title' => ['nullable', 'string', 'max:255'],
            'crop_type' => ['nullable', 'string', 'max:150'],
            'farm_area_hectares' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'farm_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'farm_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'farm_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $existingActivity = DB::table('erp_field_activities')
            ->where('id', $activity)
            ->first();

        if (! $existingActivity) {
            abort(404, 'Field activity not found.');
        }

        $isOperationalFieldStaff = $request->user()->role === 'field_operations_staff';
        $isAssignedEmployee = DB::table('erp_employees')
            ->where('id', $existingActivity->assigned_employee_id)
            ->where('user_id', $request->user()->id)
            ->exists();

        abort_unless($isOperationalFieldStaff && $isAssignedEmployee, 403, 'Only assigned operational field staff can update inspection records.');

        if ($existingActivity->status === 'completed') {
            $hasApproval = DB::table('erp_field_activity_edit_requests')
                ->where('activity_id', $activity)
                ->where('requested_by', $request->user()->id)
                ->where('status', 'approved')
                ->exists();

            abort_unless($hasApproval, 403, 'An approved edit request is required before changing a completed activity.');
        }

        $photoPath = $request->hasFile('farm_photo')
            ? $request->file('farm_photo')->store('farm-inspections', 'public')
            : $existingActivity->farm_photo_path;

        DB::table('erp_field_activities')
            ->where('id', $activity)
            ->update([
                'status' => $validated['status'],
                'inspection_notes' => $validated['inspection_notes'] ?? null,
                'result' => $validated['result'] ?? null,
                'season_progress' => $validated['season_progress'] ?? null,
                'lot_title' => $validated['lot_title'] ?? null,
                'crop_type' => $validated['crop_type'] ?? null,
                'farm_area_hectares' => $validated['farm_area_hectares'] ?? null,
                'farm_latitude' => $validated['farm_latitude'] ?? null,
                'farm_longitude' => $validated['farm_longitude'] ?? null,
                'farm_photo_path' => $photoPath,
                'completed_at' => $validated['status'] === 'completed'
                    ? ($existingActivity->completed_at ?? now())
                    : null,
                'updated_at' => now(),
            ]);

        return redirect()
            ->back()
            ->with('success', 'Field activity updated successfully.');
    }

    public function requestEdit(Request $request, int $activity)
    {
        $validated = $request->validate([
            'inspection_notes' => ['nullable', 'string', 'max:5000'],
            'result' => ['nullable', 'string', 'max:5000'],
            'season_progress' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);
        $existingActivity = DB::table('erp_field_activities')->where('id', $activity)->first();
        abort_if($existingActivity === null, 404);
        $isAssignedEmployee = DB::table('erp_employees')->where('id', $existingActivity->assigned_employee_id)->where('user_id', $request->user()->id)->exists();
        abort_unless($request->user()->role === 'field_operations_staff' && $isAssignedEmployee && $existingActivity->status === 'completed', 403);

        DB::table('erp_field_activity_edit_requests')->insert([
            'activity_id' => $activity,
            'requested_by' => $request->user()->id,
            'inspection_notes' => $validated['inspection_notes'] ?? null,
            'result' => $validated['result'] ?? null,
            'season_progress' => $validated['season_progress'] ?? null,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Edit request submitted to Subsidy Staff and the Field Operations Supervisor.');
    }

    public function reviewEditRequest(Request $request, int $editRequest)
    {
        abort_unless(in_array($request->user()->role, ['subsidy', 'subsidy_staff', 'field_operations'], true), 403);
        $validated = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'review_notes' => ['nullable', 'string', 'max:2000']]);
        $edit = DB::table('erp_field_activity_edit_requests')->where('id', $editRequest)->where('status', 'pending')->first();
        abort_if($edit === null, 404);

        DB::transaction(function () use ($edit, $validated, $request): void {
            DB::table('erp_field_activity_edit_requests')->where('id', $edit->id)->update([
                'status' => $validated['status'], 'reviewed_by' => $request->user()->id, 'review_notes' => $validated['review_notes'] ?? null, 'reviewed_at' => now(), 'updated_at' => now(),
            ]);
            if ($validated['status'] === 'approved') {
                DB::table('erp_field_activities')->where('id', $edit->activity_id)->update(['inspection_notes' => $edit->inspection_notes, 'result' => $edit->result, 'season_progress' => $edit->season_progress, 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Field activity edit request reviewed.');
    }

    private function canManageAssignments(Request $request): bool
    {
        return in_array($request->user()->role, ['subsidy', 'subsidy_staff', 'field_operations'], true);
    }
}
