<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airways', function (Blueprint $table) {
            $table->id();
            $table->string('airway_number')->unique();
            $table->timestamps();
        });

        $numbers = DB::table('shipments')
            ->whereNull('deleted_at')
            ->whereNotNull('shipment_number')
            ->where('shipment_number', '!=', '')
            ->distinct()
            ->pluck('shipment_number');

        $now = now();
        $rows = [];
        foreach ($numbers as $number) {
            $number = trim((string) $number);
            if ($number === '' || isset($rows[$number])) {
                continue;
            }
            $rows[$number] = [
                'airway_number' => $number,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('airways')->insert(array_values($rows));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('airways');
    }
};
