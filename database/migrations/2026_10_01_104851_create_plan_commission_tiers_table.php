<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_commission_tiers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->cascadeOnDelete();

            $table->decimal('min_pvp', 10, 2);

            $table->decimal('max_pvp', 10, 2)
                ->nullable();

            $table->decimal('percentage', 5, 2);

            $table->timestamps();

            $table->unique(
                ['plan_id', 'min_pvp'],
                'plan_commission_tiers_plan_id_min_pvp_unique',
            );

            $table->index(
                ['plan_id', 'max_pvp'],
                'plan_commission_tiers_plan_id_max_pvp_index',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_commission_tiers');
    }
};