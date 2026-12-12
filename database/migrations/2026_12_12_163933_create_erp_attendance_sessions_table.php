<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('erp_attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained('erp_attendance_records')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('erp_employees')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('session_number');
            $table->string('status')->default('present');
            $table->string('clock_in')->nullable();
            $table->string('clock_out')->nullable();
            $table->string('clock_in_photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'date', 'session_number']);
            $table->index(['employee_id', 'date', 'session_number']);
        });

        DB::table('erp_attendance_records')
            ->whereNotNull('clock_in')
            ->where('clock_in', '<>', '')
            ->orderBy('id')
            ->chunkById(500, function (Collection $records): void {
                foreach ($records as $record) {
                    DB::table('erp_attendance_sessions')->insertOrIgnore([
                        'attendance_record_id' => $record->id,
                        'employee_id' => $record->employee_id,
                        'date' => $record->date,
                        'session_number' => 1,
                        'status' => $record->status,
                        'clock_in' => $record->clock_in,
                        'clock_out' => $record->clock_out,
                        'clock_in_photo_path' => $record->clock_in_photo_path,
                        'notes' => $record->notes,
                        'created_at' => $record->created_at,
                        'updated_at' => $record->updated_at,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('erp_attendance_sessions');
    }
};
