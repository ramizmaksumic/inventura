<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enforce "one Owner, one venue" at the database level (plan 3.3).
     * Safe only after the legacy dual-ownership conflict for user 1 was
     * resolved in the Phase 01.6 data cleanup step (Kafe Ramiz removed).
     */
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex('teams_user_id_index');
            $table->unique('user_id');
            $table->foreign('user_id')->references('id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->index('user_id', 'teams_user_id_index');
        });
    }
};
