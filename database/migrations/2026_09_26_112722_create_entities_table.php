<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entities', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->string('slug', 180)->unique();

            $table->string('legal_name', 200)->nullable();
            $table->string('tax_id', 50)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website')->nullable();

            $table->string('logo')->nullable();

            $table->string('contact_person', 150)->nullable();
            $table->text('notes')->nullable();

            $table->string('status', 20)
                ->default('active')
                ->index();

            $table->string('timezone', 50)
                ->default('Europe/Madrid');

            $table->string('locale', 5)
                ->default('es');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entities');
    }
};