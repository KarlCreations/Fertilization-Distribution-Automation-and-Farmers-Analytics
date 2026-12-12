<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AutomatedAttendanceService
{
    /**
     * Default shift start and end times (24h H:i format).
     *
     * @return array{start: string, end: string, label: string}
     */
    public function shiftWindow(?string $shiftType): array
    {
        return match ($shiftType) {
            'afternoon' => ['start' => '16:00', 'end' => '23:59', 'label' => 'Afternoon (4:00 PM - 12:00 AM)'],
            'night' => ['start' => '00:00', 'end' => '08:00', 'label' => 'Night (12:00 AM - 8:00 AM)'],
            'field_duty' => ['start' => '08:00', 'end' => '17:00', 'label' => 'Field Duty (8:00 AM - 5:00 PM)'],
            default => ['start' => '08:00', 'end' => '17:00', 'label' => 'Morning (8:00 AM - 5:00 PM)'],
        };
    }

    public function isLate(?string $shiftType, Carbon $clockIn): bool
    {
        return $clockIn->format('H:i') > $this->shiftWindow($shiftType)['start'];
    }

    /**
     * Automatically record attendance for active employees on a given date
     * using scheduled shifts and approved leave requests.
     *
     * @return array{recorded: int, skipped: int, present: int, scheduled: int, on_leave: int, rest_day: int}
     */
    public function autoRecordForDate(string $date, bool $overwriteExisting = false): array
    {
        $employees = DB::table('erp_employees')
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id']);

        if ($employees->isEmpty()) {
            return [
                'recorded' => 0,
                'skipped' => 0,
                'present' => 0,
                'scheduled' => 0,
                'on_leave' => 0,
                'rest_day' => 0,
            ];
        }

        $employeeIds = $employees->pluck('id');

        $existingByEmployee = DB::table('erp_attendance_records')
            ->whereDate('date', $date)
            ->whereIn('employee_id', $employeeIds)
            ->get(['employee_id', 'clock_in', 'status'])
            ->keyBy('employee_id');

        $approvedLeaveEmployeeIds = DB::table('erp_leave_requests')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->whereIn('employee_id', $employeeIds)
            ->pluck('employee_id')
            ->flip();

        $shiftsByEmployee = DB::table('erp_shifts')
            ->where('shift_date', $date)
            ->where('status', '!=', 'cancelled')
            ->whereIn('employee_id', $employeeIds)
            ->orderByDesc('id')
            ->get(['employee_id', 'shift_type'])
            ->unique('employee_id')
            ->keyBy('employee_id');

        $now = now();
        $recordsToUpsert = [];
        $stats = [
            'recorded' => 0,
            'skipped' => 0,
            'present' => 0,
            'scheduled' => 0,
            'on_leave' => 0,
            'rest_day' => 0,
        ];

        foreach ($employees as $employee) {
            $existing = $existingByEmployee->get($employee->id);
            $hasExistingClockIn = $existing && is_string($existing->clock_in) && trim($existing->clock_in) !== '';

            if ($existing && (! $overwriteExisting || $hasExistingClockIn)) {
                $stats['skipped']++;

                continue;
            }

            if ($approvedLeaveEmployeeIds->has($employee->id)) {
                $status = 'on_leave';
                $clockIn = null;
                $clockOut = null;
                $notes = 'Auto-recorded from approved leave';
                $stats['on_leave']++;
            } elseif ($shiftsByEmployee->has($employee->id)) {
                $shift = $shiftsByEmployee->get($employee->id);

                $status = 'scheduled';
                $clockIn = null;
                $clockOut = null;
                $notes = 'Scheduled '.str_replace('_', ' ', $shift->shift_type).' shift; awaiting clock-in';

                $stats['scheduled']++;
            } else {
                $status = 'rest_day';
                $clockIn = null;
                $clockOut = null;
                $notes = 'Auto-recorded: rest day (no shift scheduled)';
                $stats['rest_day']++;
            }

            $recordsToUpsert[] = [
                'employee_id' => $employee->id,
                'date' => $date,
                'status' => $status,
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
                'notes' => $notes,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $stats['recorded']++;
        }

        if ($recordsToUpsert !== []) {
            DB::transaction(function () use ($recordsToUpsert): void {
                DB::table('erp_attendance_records')->upsert(
                    $recordsToUpsert,
                    ['employee_id', 'date'],
                    ['status', 'clock_in', 'clock_out', 'notes', 'updated_at'],
                );
            });
        }

        return $stats;
    }

    /**
     * Record an employee clock-in or clock-out for the current attendance session.
     *
     * @return array{ok: bool, message: string, status?: string, clock_in?: string, clock_out?: ?string, session_number?: int}
     */
    public function clockEmployee(int $employeeId, string $date, string $action, ?string $time = null): array
    {
        $employee = DB::table('erp_employees')
            ->where('id', $employeeId)
            ->where('is_active', true)
            ->first(['id']);

        if (! $employee) {
            return ['ok' => false, 'message' => 'Active employee record not found.'];
        }

        if (! in_array($action, ['clock_in', 'clock_out'], true)) {
            return ['ok' => false, 'message' => 'Invalid attendance action.'];
        }

        $timestamp = $time ? Carbon::createFromFormat('H:i', $time) : now();
        $formattedTime = $timestamp->format('h:i A');
        $now = now();

        return DB::transaction(function () use ($employeeId, $date, $action, $timestamp, $formattedTime, $now): array {
            $attendance = DB::table('erp_attendance_records')
                ->where('employee_id', $employeeId)
                ->whereDate('date', $date)
                ->lockForUpdate()
                ->first();

            $latestSession = DB::table('erp_attendance_sessions')
                ->where('employee_id', $employeeId)
                ->whereDate('date', $date)
                ->orderByDesc('session_number')
                ->lockForUpdate()
                ->first();

            if (! $latestSession && filled($attendance?->clock_in)) {
                DB::table('erp_attendance_sessions')->insertOrIgnore([
                    'attendance_record_id' => $attendance->id,
                    'employee_id' => $employeeId,
                    'date' => $date,
                    'session_number' => 1,
                    'status' => $attendance->status,
                    'clock_in' => $attendance->clock_in,
                    'clock_out' => $attendance->clock_out,
                    'clock_in_photo_path' => $attendance->clock_in_photo_path,
                    'notes' => $attendance->notes,
                    'created_at' => $attendance->created_at ?? $now,
                    'updated_at' => $attendance->updated_at ?? $now,
                ]);

                $latestSession = DB::table('erp_attendance_sessions')
                    ->where('employee_id', $employeeId)
                    ->whereDate('date', $date)
                    ->orderByDesc('session_number')
                    ->lockForUpdate()
                    ->first();
            }

            if ($action === 'clock_in') {
                if ($latestSession && ! filled($latestSession->clock_out)) {
                    return [
                        'ok' => false,
                        'message' => 'Clock out of your current attendance session before clocking in again.',
                    ];
                }

                $sessionNumber = ((int) ($latestSession->session_number ?? 0)) + 1;
                $shiftType = DB::table('erp_shifts')
                    ->where('employee_id', $employeeId)
                    ->where('shift_date', $date)
                    ->where('status', '!=', 'cancelled')
                    ->orderByDesc('id')
                    ->value('shift_type');
                $status = $sessionNumber === 1 && $this->isLate($shiftType, $timestamp) ? 'late' : 'present';

                if (! $attendance) {
                    $attendanceId = DB::table('erp_attendance_records')->insertGetId([
                        'employee_id' => $employeeId,
                        'date' => $date,
                        'status' => $status,
                        'clock_in' => $formattedTime,
                        'clock_out' => null,
                        'notes' => 'Auto-recorded via time clock',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $attendanceId = (int) $attendance->id;
                    $updates = [
                        'clock_out' => null,
                        'clock_in_photo_path' => null,
                        'updated_at' => $now,
                    ];

                    if (! filled($attendance->clock_in)) {
                        $updates['status'] = $status;
                        $updates['clock_in'] = $formattedTime;
                        $updates['notes'] = 'Auto-recorded via time clock';
                    }

                    DB::table('erp_attendance_records')->where('id', $attendanceId)->update($updates);
                }

                DB::table('erp_attendance_sessions')->insert([
                    'attendance_record_id' => $attendanceId,
                    'employee_id' => $employeeId,
                    'date' => $date,
                    'session_number' => $sessionNumber,
                    'status' => $status,
                    'clock_in' => $formattedTime,
                    'clock_out' => null,
                    'notes' => 'Employee attendance session',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return [
                    'ok' => true,
                    'message' => "Attendance session {$sessionNumber} started at {$formattedTime}.",
                    'status' => $status,
                    'clock_in' => $formattedTime,
                    'clock_out' => null,
                    'session_number' => $sessionNumber,
                ];
            }

            if (! $latestSession || ! filled($latestSession->clock_in)) {
                return ['ok' => false, 'message' => 'Clock in before clocking out.'];
            }

            if (filled($latestSession->clock_out)) {
                return ['ok' => false, 'message' => 'This attendance session is already clocked out.'];
            }

            $clockInTime = Carbon::parse($latestSession->clock_in);
            if ($timestamp->format('H:i') <= $clockInTime->format('H:i')) {
                return ['ok' => false, 'message' => 'Clock-out time must be later than clock-in time.'];
            }

            DB::table('erp_attendance_sessions')->where('id', $latestSession->id)->update([
                'clock_out' => $formattedTime,
                'updated_at' => $now,
            ]);
            DB::table('erp_attendance_records')->where('id', $latestSession->attendance_record_id)->update([
                'clock_out' => $formattedTime,
                'updated_at' => $now,
            ]);

            return [
                'ok' => true,
                'message' => "Attendance session {$latestSession->session_number} ended at {$formattedTime}.",
                'status' => $latestSession->status,
                'clock_in' => $latestSession->clock_in,
                'clock_out' => $formattedTime,
                'session_number' => (int) $latestSession->session_number,
            ];
        });
    }

    /**
     * Sync an approved leave range to daily attendance records
     * without overwriting actual clock-ins.
     */
    public function syncApprovedLeave(int $employeeId, string $startDate, string $endDate): void
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start) || $start->diffInDays($end) > 60) {
            return;
        }

        $now = now();
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dateStr = $cursor->toDateString();

            $existing = DB::table('erp_attendance_records')
                ->where('employee_id', $employeeId)
                ->whereDate('date', $dateStr)
                ->first();

            $hasClockIn = $existing
                && is_string($existing->clock_in)
                && trim($existing->clock_in) !== '';

            if (! $hasClockIn) {
                DB::table('erp_attendance_records')->upsert(
                    [[
                        'employee_id' => $employeeId,
                        'date' => $dateStr,
                        'status' => 'on_leave',
                        'clock_in' => null,
                        'clock_out' => null,
                        'notes' => 'Auto-synced from approved leave',
                        'created_at' => $existing?->created_at ?? $now,
                        'updated_at' => $now,
                    ]],
                    ['employee_id', 'date'],
                    ['status', 'clock_in', 'clock_out', 'notes', 'updated_at'],
                );
            }

            $cursor->addDay();
        }
    }
}
