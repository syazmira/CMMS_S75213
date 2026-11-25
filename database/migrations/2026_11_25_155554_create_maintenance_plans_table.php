<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('title');
            $table->text('task_description');
            $table->string('trigger_type', 30);
            $table->unsignedInteger('interval_days')->nullable();
            $table->decimal('interval_hours', 12, 2)->nullable();
            $table->date('last_completed_on')->nullable();
            $table->decimal('last_completed_hours', 12, 2)->nullable();
            $table->string('source_label')->default('Synthetic teaching scenario');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['asset_id', 'is_active']);
            $table->index('trigger_type');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE maintenance_plans ADD CONSTRAINT maintenance_plans_trigger_type_check CHECK (trigger_type IN ('calendar', 'running_hours', 'dual'))");
            DB::statement('ALTER TABLE maintenance_plans ADD CONSTRAINT maintenance_plans_interval_days_check CHECK (interval_days IS NULL OR interval_days > 0)');
            DB::statement('ALTER TABLE maintenance_plans ADD CONSTRAINT maintenance_plans_interval_hours_check CHECK (interval_hours IS NULL OR interval_hours > 0)');
            DB::statement(<<<'SQL'
                ALTER TABLE maintenance_plans ADD CONSTRAINT maintenance_plans_baseline_check CHECK (
                    (trigger_type = 'calendar'
                        AND interval_days IS NOT NULL
                        AND last_completed_on IS NOT NULL
                        AND interval_hours IS NULL
                        AND last_completed_hours IS NULL)
                    OR (trigger_type = 'running_hours'
                        AND interval_hours IS NOT NULL
                        AND last_completed_hours IS NOT NULL
                        AND interval_days IS NULL
                        AND last_completed_on IS NULL)
                    OR (trigger_type = 'dual'
                        AND interval_days IS NOT NULL
                        AND interval_hours IS NOT NULL
                        AND last_completed_on IS NOT NULL
                        AND last_completed_hours IS NOT NULL)
                )
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_plans');
    }
};
