<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Enforces users.role_id as a NOT NULL foreign key to roles.
 * Run only after `php artisan roles:verify` reports PASS.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $usersWithoutRole = DB::table('users')->whereNull('role_id')->count();

        if ($usersWithoutRole > 0) {
            throw new RuntimeException(
                "Constraint stopped: {$usersWithoutRole} user(s) have no role_id. Run roles:verify first."
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();

            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->unsignedBigInteger('role_id')->nullable()->change();
        });
    }
};
