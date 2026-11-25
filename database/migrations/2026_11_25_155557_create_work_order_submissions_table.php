<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_order_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('submitted_at');
            $table->date('completed_on');
            $table->decimal('completed_hours', 12, 2)->nullable();
            $table->text('completion_evidence');
            $table->timestampTz('returned_at')->nullable();
            $table->text('return_reason')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->index(['work_order_id', 'submitted_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE work_order_submissions ADD CONSTRAINT work_order_submissions_hours_check CHECK (completed_hours IS NULL OR completed_hours >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_submissions');
    }
};
