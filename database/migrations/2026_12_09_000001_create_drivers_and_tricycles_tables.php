<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact', 30)->nullable();
            $table->string('driver_type', 20)->default('regular');
            $table->string('status', 20)->default('active');
            $table->timestampTz('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['driver_type', 'status']);
        });

        Schema::create('tricycles', function (Blueprint $table) {
            $table->id();
            $table->string('unit_number', 30)->unique();
            $table->string('plate_number', 30)->unique();
            $table->string('model', 100);
            $table->decimal('daily_rate', 10, 2);
            $table->string('status', 20)->default('active');
            $table->timestampTz('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tricycles');
        Schema::dropIfExists('drivers');
    }
};
