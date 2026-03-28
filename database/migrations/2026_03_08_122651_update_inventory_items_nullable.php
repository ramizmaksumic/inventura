<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->integer('quantity')->nullable()->change();
            $table->integer('previous_quantity')->nullable()->change();
            $table->integer('difference')->nullable()->change();

            $table->decimal('volume', 10, 3)->nullable()->change();
            $table->decimal('previous_volume', 10, 3)->nullable()->change();
            $table->decimal('volume_difference', 10, 3)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
