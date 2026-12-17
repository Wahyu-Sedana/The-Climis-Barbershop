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
        Schema::create('branch_service', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price')->nullable()->comment('Kosong = memakai harga dasar layanan');
            $table->timestamps();

            $table->unique(['branch_id', 'service_id']);
        });

        $this->offerExistingServicesAtEveryBranch();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_service');
    }

    /**
     * Before this change every service was offered at every branch, so keep that as the starting point.
     */
    private function offerExistingServicesAtEveryBranch(): void
    {
        $now = now();

        foreach (DB::table('branches')->pluck('id') as $branchId) {
            DB::table('branch_service')->insert(
                DB::table('services')->pluck('id')->map(fn (int $serviceId): array => [
                    'branch_id' => $branchId,
                    'service_id' => $serviceId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            );
        }
    }
};
