<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('tricycles')->restrictOnDelete();
            $table->foreignId('original_driver_id')->constrained('drivers')->restrictOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('status', 20)->default('scheduled');
            $table->string('cancellation_reason', 250)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['unit_id', 'starts_at', 'ends_at']);
            $table->index(['original_driver_id', 'starts_at', 'ends_at']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('assignment_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('tricycles')->restrictOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->restrictOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->boolean('is_initial')->default(false);
            $table->string('change_reason', 250)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['unit_id', 'starts_at', 'ends_at']);
            $table->index(['driver_id', 'starts_at', 'ends_at']);
            $table->index(['assignment_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_segments');
        Schema::dropIfExists('assignments');
    }
};
