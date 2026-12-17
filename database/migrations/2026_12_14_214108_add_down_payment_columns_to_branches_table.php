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
        Schema::table('branches', function (Blueprint $table) {
            $table->unsignedInteger('down_payment_amount')->default(0)->after('instagram');
            $table->string('bank_name')->nullable()->after('down_payment_amount');
            $table->string('bank_account_number', 50)->nullable()->after('bank_name');
            $table->string('bank_account_name')->nullable()->after('bank_account_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['down_payment_amount', 'bank_name', 'bank_account_number', 'bank_account_name']);
        });
    }
};
