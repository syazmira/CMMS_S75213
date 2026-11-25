<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('description');
            $table->string('stock_unit', 30);
            $table->decimal('quantity', 12, 2)->default(0);
            $table->decimal('reorder_level', 12, 2)->default(0);
            $table->timestampsTz();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spare_items ADD CONSTRAINT spare_items_quantity_check CHECK (quantity >= 0)');
            DB::statement('ALTER TABLE spare_items ADD CONSTRAINT spare_items_reorder_level_check CHECK (reorder_level >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_items');
    }
};
