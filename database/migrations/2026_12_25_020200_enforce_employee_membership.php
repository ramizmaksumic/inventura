<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enforce "one Employee, one venue" and "pivot role is always
     * employee" at the database level (plan 3.3). Safe to run now: the
     * real team_user table is empty (0 rows), so these are purely
     * additive guarantees, not a data migration.
     */
    public function up(): void
    {
        Schema::table('team_user', function (Blueprint $table) {
            $table->string('role')->nullable(false)->change();
        });

        Schema::table('team_user', function (Blueprint $table) {
            $table->unique('user_id');
            $table->foreign('team_id')->references('id')->on('teams')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('user_id')->references('id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        // CHECK constraints are MySQL 8.0.16+ only; SQLite's ALTER TABLE
        // cannot add one after the fact, and the Pest suite only needs the
        // NOT NULL guarantee above to exercise this migration safely.
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE team_user ADD CONSTRAINT team_user_role_employee_check CHECK (role = 'employee')");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE team_user DROP CONSTRAINT team_user_role_employee_check');
        }

        Schema::table('team_user', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
        });

        Schema::table('team_user', function (Blueprint $table) {
            $table->string('role')->nullable()->change();
        });
    }
};
