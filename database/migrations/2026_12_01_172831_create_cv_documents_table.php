
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cv_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('candidate_profile_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('document_type', 20);
            $table->string('original_filename');
            $table->string('disk', 50)->default('local');
            $table->string('path');

            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            $table->string('checksum', 64)->nullable();

            $table->string('processing_status', 30)
                ->default('pending');

            $table->json('extracted_data')->nullable();
            $table->string('extraction_schema_version', 30)->nullable();
            $table->timestamp('extracted_at')->nullable();

            $table->timestamps();

            $table->index(['candidate_profile_id', 'document_type']);
            $table->index(['candidate_profile_id', 'processing_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_documents');
    }
};
