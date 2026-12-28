<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (!Schema::hasColumn('sales', 'ksa_rate')) {
                $table->decimal('ksa_rate', 12, 4)->nullable()->after('net_total');
            }
            if (!Schema::hasColumn('sales', 'converted_total')) {
                $table->decimal('converted_total', 12, 2)->nullable()->after('ksa_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'converted_total')) {
                $table->dropColumn('converted_total');
            }
            if (Schema::hasColumn('sales', 'ksa_rate')) {
                $table->dropColumn('ksa_rate');
            }
        });
    }
};
