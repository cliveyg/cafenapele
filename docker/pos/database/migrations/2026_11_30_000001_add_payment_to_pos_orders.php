<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafenapele_pos_orders', function (Blueprint $table): void {
            $table->string('payment_method', 20)->nullable();
            $table->decimal('service_charge', 15, 2)->default(0);
            $table->boolean('service_charge_waived')->default(false);
            $table->decimal('amount_tendered', 15, 2)->nullable();
            $table->decimal('tip_amount', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('cafenapele_pos_orders', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'service_charge', 'service_charge_waived', 'amount_tendered', 'tip_amount']);
        });
    }
};
