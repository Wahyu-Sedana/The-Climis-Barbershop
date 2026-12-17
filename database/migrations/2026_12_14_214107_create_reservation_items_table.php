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
        Schema::create('reservation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('is_loyalty_reward')->default(false);
            $table->timestamps();
        });

        $this->moveReservationServicesToItems();

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Only the first service of each reservation can be restored.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('service_id')->nullable()->after('branch_id')->constrained()->restrictOnDelete();
        });

        DB::table('reservations')->update([
            'service_id' => DB::table('reservation_items')
                ->select('service_id')
                ->whereColumn('reservation_items.reservation_id', 'reservations.id')
                ->orderBy('id')
                ->limit(1),
        ]);

        Schema::dropIfExists('reservation_items');
    }

    /**
     * Existing reservations had exactly one service: turn it into the reservation's single item.
     */
    private function moveReservationServicesToItems(): void
    {
        DB::table('reservations')
            ->join('services', 'services.id', '=', 'reservations.service_id')
            ->select('reservations.id', 'reservations.service_id', 'reservations.price', 'reservations.points_used', 'services.duration_minutes', 'reservations.created_at')
            ->orderBy('reservations.id')
            ->chunk(500, function ($reservations): void {
                DB::table('reservation_items')->insert($reservations->map(fn (object $reservation): array => [
                    'reservation_id' => $reservation->id,
                    'service_id' => $reservation->service_id,
                    'price' => $reservation->price,
                    'duration_minutes' => $reservation->duration_minutes,
                    'is_loyalty_reward' => $reservation->points_used > 0,
                    'created_at' => $reservation->created_at,
                    'updated_at' => $reservation->created_at,
                ])->all());
            });
    }
};
