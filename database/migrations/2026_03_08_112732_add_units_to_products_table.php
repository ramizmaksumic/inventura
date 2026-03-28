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
        Schema::table('products', function (Blueprint $table) {
            $table->string('unit_type')
                ->default('piece')
                ->after('name');

            $table->decimal('package_volume', 8, 3)
                ->nullable()
                ->after('unit_type');

            $table->decimal('dose_size', 8, 3)
                ->nullable()
                ->after('package_volume');

            $table->integer('doses_per_package')
                ->nullable()
                ->after('dose_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'unit_type',
                'package_volume',
                'dose_size',
                'doses_per_package'
            ]); //
        });
    }
};
