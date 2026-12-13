<?php

use App\Services\AutomatedAttendanceService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('hr:auto-record-attendance {--date=} {--overwrite}', function (AutomatedAttendanceService $service) {
    $date = $this->option('date') ?: now()->toDateString();
    $overwrite = (bool) $this->option('overwrite');
    $stats = $service->autoRecordForDate($date, $overwrite);

    $this->info("Automated attendance for {$date}: {$stats['recorded']} recorded ({$stats['present']} present, {$stats['on_leave']} on leave, {$stats['rest_day']} rest day), {$stats['skipped']} preserved.");
})->purpose('Automatically record daily HR employee attendance from scheduled shifts and approved leave requests');

Schedule::command('hr:auto-record-attendance')->dailyAt('08:05');
