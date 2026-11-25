<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_plan_id')->constrained()->restrictOnDelete();
            $table->string('state', 30)->default('open');
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('started_at')->nullable();
            $table->foreignId('started_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('submitted_at')->nullable();
            $table->foreignId('submitted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('completed_on')->nullable();
            $table->decimal('completed_hours', 12, 2)->nullable();
            $table->text('completion_evidence')->nullable();
            $table->timestampTz('returned_at')->nullable();
            $table->text('return_reason')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['state', 'assigned_to_id']);
            $table->index('maintenance_plan_id');
        });

        DB::statement("CREATE UNIQUE INDEX work_orders_one_active_per_plan ON work_orders (maintenance_plan_id) WHERE state IN ('open', 'in_progress', 'submitted')");

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE work_orders ADD CONSTRAINT work_orders_state_check CHECK (state IN ('open', 'in_progress', 'submitted', 'closed'))");
            DB::statement(<<<'SQL'
                ALTER TABLE work_orders ADD CONSTRAINT work_orders_submission_check CHECK (
                    state NOT IN ('submitted', 'closed')
                    OR (completed_on IS NOT NULL AND completion_evidence IS NOT NULL)
                )
                SQL);
            DB::statement(<<<'SQL'
                ALTER TABLE work_orders ADD CONSTRAINT work_orders_closure_check CHECK (
                    state <> 'closed'
                    OR (closed_at IS NOT NULL AND approved_by_id IS NOT NULL)
                )
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
