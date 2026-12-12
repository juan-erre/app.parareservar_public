<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plan_id')
                ->constrained('plans')
                ->cascadeOnDelete();

            $table->string('code', 50);

            $table->boolean('enabled')
                ->default(false);

            $table->timestamps();

            $table->unique(
                ['plan_id', 'code'],
                'plan_features_plan_id_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_features');
    }
};