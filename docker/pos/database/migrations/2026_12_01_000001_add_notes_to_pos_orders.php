<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafenapele_pos_orders', function (Blueprint $table): void {
            $table->text('payment_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cafenapele_pos_orders', function (Blueprint $table): void {
            $table->dropColumn('payment_notes');
        });
    }
};
