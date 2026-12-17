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
        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedInteger('down_payment')->default(0)->after('price');
            $table->string('payment_proof')->nullable()->after('down_payment');
            $table->unsignedTinyInteger('rating')->nullable()->after('cancellation_reason');
            $table->text('review')->nullable()->after('rating');
            $table->timestamp('reviewed_at')->nullable()->after('cancelled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['down_payment', 'payment_proof', 'rating', 'review', 'reviewed_at']);
        });
    }
};
