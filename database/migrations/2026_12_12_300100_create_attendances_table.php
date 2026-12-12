<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Attendance (check-in) records. The event is reached through the
 * registration, so an attendance can never point at a different event
 * than its registration.
 *
 * active_marker is 1 for the current check-in and NULL once an authorised
 * user voids it. Unique indexes allow repeated NULLs (MySQL and SQLite),
 * so unique(registration_id, active_marker) permits only one current
 * attendance per registration while voided rows stay as audit history.
 * qr_token_id is unique, so one QR token can produce at most one record.
 *
 * All date-time columns are DATETIME holding UTC values written by the
 * application; pages show them in Malaysia Time through CampusTime.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->restrictOnDelete();
            $table->boolean('active_marker')->nullable();
            $table->string('method', 10);
            $table->foreignId('qr_token_id')->nullable()->unique()->constrained('attendance_qr_tokens')->restrictOnDelete();
            $table->dateTime('checked_in_at');
            $table->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason', 255)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['registration_id', 'active_marker'], 'attendances_one_current_per_registration');
            $table->index(['registration_id', 'checked_in_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
