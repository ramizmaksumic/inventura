<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the ON DELETE CASCADE on products/inventories/inventory_items
     * with RESTRICT (plan 3.3, audit F-04/F-05). A deleted user or product
     * must never silently take historical inventories/items down with it;
     * the application already blocks these deletes (Phase 01.3), this adds
     * the same guarantee at the database level for any writer.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->foreign('team_id')->references('id')->on('teams')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropForeign(['created_by']);
        });
        Schema::table('inventories', function (Blueprint $table) {
            $table->foreign('team_id')->references('id')->on('teams')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('created_by')->references('id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign(['inventory_id']);
            $table->dropForeign(['product_id']);
        });
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->foreign('inventory_id')->references('id')->on('inventories')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('product_id')->references('id')->on('products')
                ->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign(['inventory_id']);
            $table->dropForeign(['product_id']);
        });
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->foreign('inventory_id')->references('id')->on('inventories')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
            $table->dropForeign(['created_by']);
        });
        Schema::table('inventories', function (Blueprint $table) {
            $table->foreign('team_id')->references('id')->on('teams')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['team_id']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->foreign('team_id')->references('id')->on('teams')->cascadeOnDelete();
        });
    }
};
