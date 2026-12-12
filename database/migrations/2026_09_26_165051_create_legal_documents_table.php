<?php 

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('entity_id')
                ->nullable()
                ->constrained('entities')
                ->nullOnDelete();

            $table->string('type', 50);

            $table->string('version', 50);

            $table->string('title_es', 200);
            $table->string('title_en', 200);

            $table->string('url', 500)
                ->nullable();

            $table->string('content_hash', 128)
                ->nullable();

            $table->string('status', 20)
                ->default('draft');

            $table->timestamp('published_at')
                ->nullable();

            $table->timestamps();

            $table->index(
                ['entity_id', 'type', 'status'],
                'legal_documents_entity_type_status_index'
            );

            $table->index(
                ['type', 'status'],
                'legal_documents_type_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_documents');
    }
};