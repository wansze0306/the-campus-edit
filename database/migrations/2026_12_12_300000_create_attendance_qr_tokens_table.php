<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * One-time nonces behind the attendance QR codes (replay protection).
 * Only the SHA-256 hash of each nonce is stored, so a copy of this table
 * never yields a usable QR code. A token can be used once (consumed_at),
 * is replaced when a newer one is issued or the registration is cancelled
 * (revoked_at), and is refused after expires_at.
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
        Schema::create('attendance_qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->restrictOnDelete();
            $table->char('nonce_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->foreignId('consumed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('revoked_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['registration_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_qr_tokens');
    }
};
