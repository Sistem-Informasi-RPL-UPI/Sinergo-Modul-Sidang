<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel persuratan resmi kolektif (SK Pembimbing & Surat Tugas Penguji).
     */
    public function up(): void
    {
        Schema::create('official_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_type', 40)->index();
            $table->string('letter_number', 120);
            $table->string('period_label', 120);
            $table->string('event_date_label', 120)->nullable();
            $table->string('status', 30)->default('draft_generated')->index();
            $table->string('signed_file_path')->nullable();
            $table->string('signed_file_name')->nullable();
            $table->string('signed_file_size', 40)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('official_letter_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('official_letter_id')->constrained('official_letters')->cascadeOnDelete();
            $table->foreignId('thesis_project_id')->constrained('thesis_projects')->cascadeOnDelete();
            $table->foreignId('sidang_registration_id')->nullable()->constrained('sidang_registrations')->nullOnDelete();
            $table->timestamps();

            $table->unique(['official_letter_id', 'thesis_project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_letter_items');
        Schema::dropIfExists('official_letters');
    }
};
