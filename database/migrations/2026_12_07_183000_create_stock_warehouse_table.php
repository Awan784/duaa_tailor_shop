<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_warehouse', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->decimal('quantity', 12, 3)->default(0);
            $table->timestamps();

            $table->unique(['stock_id', 'warehouse_id']);
            $table->index('warehouse_id');
        });

        // Move existing stock warehouse qty into pivot (one product, one warehouse qty)
        $stocks = DB::table('stocks')
            ->whereNotNull('warehouse_id')
            ->whereNull('deleted_at')
            ->get(['id', 'warehouse_id', 'quantity']);

        $now = now();
        foreach ($stocks as $stock) {
            DB::table('stock_warehouse')->insert([
                'stock_id' => $stock->id,
                'warehouse_id' => $stock->warehouse_id,
                'quantity' => is_numeric($stock->quantity) ? $stock->quantity : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_warehouse');
    }
};
