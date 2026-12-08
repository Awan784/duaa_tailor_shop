<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_warehouse', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 4)->default(0)->after('quantity');
        });

        // Copy current stock purchase_price into each warehouse row
        DB::statement('
            UPDATE stock_warehouse sw
            INNER JOIN stocks s ON s.id = sw.stock_id
            SET sw.purchase_price = CAST(IFNULL(s.purchase_price, 0) AS DECIMAL(12,4))
        ');
    }

    public function down(): void
    {
        Schema::table('stock_warehouse', function (Blueprint $table) {
            $table->dropColumn('purchase_price');
        });
    }
};
