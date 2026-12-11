<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Adds a nullable role_id column to users. The foreign key and NOT NULL
 * constraint are added in a later migration, after existing users have
 * been backfilled and verified.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable()->after('role')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role_id']);
            $table->dropColumn('role_id');
        });
    }
};
