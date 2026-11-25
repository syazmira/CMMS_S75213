<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->decimal('reading_hours', 12, 2);
            $table->timestampTz('recorded_at');
            $table->foreignId('recorded_by_id')->constrained('users')->restrictOnDelete();
            $table->string('note')->nullable();
            $table->timestampsTz();

            $table->index(['asset_id', 'recorded_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE meter_readings ADD CONSTRAINT meter_readings_hours_check CHECK (reading_hours >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
