<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Every date-time column is DATETIME and holds UTC values written by the
 * application (app.timezone = UTC). MySQL never converts DATETIME using
 * the session time zone, so the stored values are exactly what Laravel
 * wrote; pages show them in Malaysia Time through CampusTime.
 *
 * active_marker is 1 while a registration is active and NULL once it is
 * cancelled. Unique indexes allow repeated NULLs (MySQL and SQLite), so
 * unique(event_id, user_id, active_marker) permits only one active
 * registration per student and event while keeping cancelled history.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_code', 20)->unique();
            $table->foreignId('event_id')->constrained('events')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('registered');
            $table->boolean('active_marker')->nullable();
            $table->dateTime('registered_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['event_id', 'user_id', 'active_marker'], 'registrations_one_active_per_user');
            $table->index(['event_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
