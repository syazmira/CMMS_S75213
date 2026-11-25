<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('subsystem');
            $table->string('location')->nullable();
            $table->string('criticality', 20)->default('medium');
            $table->string('service_status', 30)->default('in_service');
            $table->boolean('has_running_hour_meter')->default(false);
            $table->timestampsTz();

            $table->index(['vessel_id', 'subsystem']);
            $table->index('criticality');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE assets ADD CONSTRAINT assets_criticality_check CHECK (criticality IN ('low', 'medium', 'high', 'critical'))");
            DB::statement("ALTER TABLE assets ADD CONSTRAINT assets_service_status_check CHECK (service_status IN ('in_service', 'withdrawn', 'under_maintenance'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
