<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The loyalty program no longer has a catalog of rewards: every 5 completed reservations earn one free
 * service, and the admin marks which service that is.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->boolean('is_loyalty_reward')->default(false)->after('is_active');
        });

        $rewardServiceId = DB::table('loyalty_rewards')->where('is_active', true)->orderBy('points_required')->value('service_id');

        if ($rewardServiceId) {
            DB::table('services')->where('id', $rewardServiceId)->update(['is_loyalty_reward' => true]);
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loyalty_reward_id');
        });

        Schema::dropIfExists('loyalty_rewards');
    }

    /**
     * Reverse the migrations.
     *
     * The reward catalog cannot be restored; an empty table is recreated.
     */
    public function down(): void
    {
        Schema::create('loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('points_required');
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('loyalty_reward_id')->nullable()->after('barber_id')->constrained()->nullOnDelete();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('is_loyalty_reward');
        });
    }
};
