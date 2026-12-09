<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('email');
                $table->unique('phone');
            }
            // Allow phone-only worker accounts
            $table->string('email')->nullable()->change();
        });

        Schema::create('sale_work_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->string('current_stage')->default('pending_assign'); // pending_assign|cutter|stitcher|checker|work_completed
            $table->unsignedBigInteger('cutter_id')->nullable();
            $table->unsignedBigInteger('stitcher_id')->nullable();
            $table->unsignedBigInteger('checker_id')->nullable();
            $table->timestamps();

            $table->unique('sale_id');
            $table->index('current_stage');
            $table->index('cutter_id');
            $table->index('stitcher_id');
            $table->index('checker_id');
        });

        Schema::create('sale_work_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->unsignedBigInteger('work_order_id');
            $table->string('stage'); // cutter|stitcher|checker
            $table->unsignedBigInteger('user_id')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->text('images')->nullable(); // JSON
            $table->text('notes')->nullable();
            $table->string('status')->default('assigned'); // assigned|completed
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('sale_id');
            $table->index('work_order_id');
            $table->index(['stage', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_work_logs');
        Schema::dropIfExists('sale_work_orders');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropUnique(['phone']);
                $table->dropColumn('phone');
            }
        });
    }
};
