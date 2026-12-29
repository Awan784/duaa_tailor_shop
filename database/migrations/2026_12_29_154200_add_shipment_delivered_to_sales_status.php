<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE sales MODIFY status ENUM('Inprocessing', 'Completed', 'Shipment', 'Delivered') NOT NULL DEFAULT 'Inprocessing'");
    }

    public function down(): void
    {
        DB::table('sales')->whereIn('status', ['Shipment', 'Delivered'])->update(['status' => 'Completed']);
        DB::statement("ALTER TABLE sales MODIFY status ENUM('Inprocessing', 'Completed') NOT NULL DEFAULT 'Inprocessing'");
    }
};
