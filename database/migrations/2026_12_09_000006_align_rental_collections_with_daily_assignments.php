<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_collections', function (Blueprint $table) {
            $table->dropUnique(['assignment_segment_id', 'due_on']);
            $table->dropConstrainedForeignId('assignment_segment_id');
            $table->unique(['assignment_id', 'due_on']);
        });

        Schema::table('rental_payments', function (Blueprint $table) {
            $table->foreignId('assignment_segment_id')->nullable()->after('rental_collection_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->after('assignment_segment_id')->constrained('drivers')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->after('driver_id')->constrained('tricycles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rental_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropConstrainedForeignId('driver_id');
            $table->dropConstrainedForeignId('assignment_segment_id');
        });

        Schema::table('rental_collections', function (Blueprint $table) {
            $table->dropUnique(['assignment_id', 'due_on']);
            $table->foreignId('assignment_segment_id')->constrained()->restrictOnDelete();
            $table->unique(['assignment_segment_id', 'due_on']);
        });
    }
};
