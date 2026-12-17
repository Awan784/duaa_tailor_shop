<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_work_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_work_logs', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('completed_at');
            }
            if (!Schema::hasColumn('sale_work_logs', 'ledger_id')) {
                $table->unsignedBigInteger('ledger_id')->nullable()->after('paid_at');
            }
        });

        // Allow worker payments in the shared ledgers table.
        DB::statement("ALTER TABLE ledgers MODIFY customer_type ENUM('customer', 'tailor', 'user') NULL");
    }

    public function down(): void
    {
        Schema::table('sale_work_logs', function (Blueprint $table) {
            if (Schema::hasColumn('sale_work_logs', 'ledger_id')) {
                $table->dropColumn('ledger_id');
            }
            if (Schema::hasColumn('sale_work_logs', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });

        DB::statement("ALTER TABLE ledgers MODIFY customer_type ENUM('customer', 'tailor') NULL");
    }
};
