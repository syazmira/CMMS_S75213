<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spare_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity_delta', 12, 2);
            $table->string('movement_type', 30);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestampTz('occurred_at');
            $table->string('note')->nullable();
            $table->timestampsTz();

            $table->index(['spare_item_id', 'occurred_at']);
            $table->index('work_order_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spare_movements ADD CONSTRAINT spare_movements_quantity_check CHECK (quantity_delta <> 0)');
            DB::statement("ALTER TABLE spare_movements ADD CONSTRAINT spare_movements_type_check CHECK (movement_type IN ('receipt', 'issue', 'correction'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_movements');
    }
};
