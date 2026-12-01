<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', [
                'PENDING_PAYMENT',
                'PAYMENT_PROCESSING',
                'PAID',
                'CONFIRMED',
                'WAITING_DEPARTURE',
                'BOARDING',
                'IN_TRANSIT',
                'ARRIVED',
                'COMPLETED',
                'CANCELLED',
                'EXPIRED',
            ])->default('PENDING_PAYMENT')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('bookings')
            ->where('status', 'ARRIVED')
            ->update(['status' => 'IN_TRANSIT']);

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', [
                'PENDING_PAYMENT',
                'PAYMENT_PROCESSING',
                'PAID',
                'CONFIRMED',
                'WAITING_DEPARTURE',
                'BOARDING',
                'IN_TRANSIT',
                'COMPLETED',
                'CANCELLED',
                'EXPIRED',
            ])->default('PENDING_PAYMENT')->change();
        });
    }
};
