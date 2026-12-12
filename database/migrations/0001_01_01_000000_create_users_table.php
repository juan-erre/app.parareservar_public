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
        Schema::create('users', function (Blueprint $table): void {
            $table->id();

            $table->string('first_name', 100);
            $table->string('last_name', 150);

            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();

            $table->string('password');

            $table->string('phone', 30)->nullable();
            $table->string('photo')->nullable();

            $table->string('status', 20)
                ->default('inactive')
                ->index();

            $table->string('locale', 5)
                ->default('es');

            $table->timestamp('last_login_at')->nullable();

            $table->timestamp('login_verification_at')
                ->nullable();

            $table->boolean('is_platform_admin')
                ->default(false)
                ->index();

            $table->rememberToken();

            $table->timestamps();

            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};