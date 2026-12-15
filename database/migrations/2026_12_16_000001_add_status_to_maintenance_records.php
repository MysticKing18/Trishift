<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->string('status', 30)->default('in_progress')->after('next_service_date');
            $table->timestampTz('completed_at')->nullable()->after('status');
        });

        DB::table('maintenance_records')->update(['status' => 'completed']);
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropColumn(['status', 'completed_at']);
        });
    }
};
