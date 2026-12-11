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
        Schema::table('sales', function (Blueprint $table) {
            $table->text('discount_reason')->nullable();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 10, 2)->nullable();
        });

        Schema::table('sale_payments', function (Blueprint $table) {
            $table->string('reference_code', 100)->nullable();
        });

        Schema::table('sale_exchanges', function (Blueprint $table) {
            $table->decimal('price_adjustment', 10, 2)->default(0);
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_exchanges', function (Blueprint $table) {
            $table->dropColumn(['price_adjustment', 'notes']);
        });

        Schema::table('sale_payments', function (Blueprint $table) {
            $table->dropColumn('reference_code');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('discount_reason');
        });
    }
};
