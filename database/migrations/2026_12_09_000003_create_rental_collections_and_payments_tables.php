<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_segment_id')->constrained()->restrictOnDelete();
            $table->date('due_on');
            $table->decimal('expected_amount', 10, 2);
            $table->string('status', 20)->default('open');
            $table->string('void_reason', 250)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['assignment_segment_id', 'due_on']);
            $table->index(['due_on', 'status']);
            $table->index('assignment_id');
        });

        Schema::create('rental_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_collection_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_received', 10, 2);
            $table->timestampTz('received_at');
            $table->string('receipt_reference', 80)->nullable();
            $table->string('status', 20)->default('recorded');
            $table->foreignId('replaces_payment_id')->nullable()->constrained('rental_payments')->nullOnDelete();
            $table->timestampTz('voided_at')->nullable();
            $table->string('void_reason', 250)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['rental_collection_id', 'status']);
            $table->index('received_at');
            $table->index('receipt_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_payments');
        Schema::dropIfExists('rental_collections');
    }
};
