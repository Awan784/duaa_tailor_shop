<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_work_orders', function (Blueprint $table) {
            $table->json('sizes')->nullable()->after('checker_id');
        });
    }

    public function down(): void
    {
        Schema::table('sale_work_orders', function (Blueprint $table) {
            $table->dropColumn('sizes');
        });
    }
};
