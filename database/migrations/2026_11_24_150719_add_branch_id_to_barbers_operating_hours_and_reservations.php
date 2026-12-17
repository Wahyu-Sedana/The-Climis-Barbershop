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
        Schema::table('barbers', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        Schema::table('operating_hours', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->dropUnique(['day_of_week']);
            $table->unique(['branch_id', 'day_of_week']);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('user_id')->constrained()->restrictOnDelete();
            $table->index(['branch_id', 'reservation_date']);
        });

        $this->assignExistingDataToFirstBranch();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['branch_id', 'reservation_date']);
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('operating_hours', function (Blueprint $table) {
            $table->dropUnique(['branch_id', 'day_of_week']);
            $table->dropConstrainedForeignId('branch_id');
            $table->unique('day_of_week');
        });

        Schema::table('barbers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }

    /**
     * Existing installations had a single location: move its barbers, hours and reservations into a first branch.
     */
    private function assignExistingDataToFirstBranch(): void
    {
        if (! DB::table('barbers')->exists() && ! DB::table('operating_hours')->exists()) {
            return;
        }

        $branchId = DB::table('branches')->insertGetId([
            'name' => 'The Climis Merdeka',
            'slug' => 'merdeka',
            'address' => config('barbershop.address'),
            'maps_query' => config('barbershop.maps_query'),
            'whatsapp' => config('barbershop.whatsapp'),
            'instagram' => config('barbershop.instagram'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('barbers')->update(['branch_id' => $branchId]);
        DB::table('operating_hours')->update(['branch_id' => $branchId]);

        DB::table('reservations')->update([
            'branch_id' => DB::table('barbers')->select('branch_id')->whereColumn('barbers.id', 'reservations.barber_id')->limit(1),
        ]);
    }
};
