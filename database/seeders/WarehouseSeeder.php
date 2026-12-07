<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = ['Pakistan Warehouse', 'Saudia Warehouse'];

        foreach ($warehouses as $name) {
            Warehouse::firstOrCreate(['name' => $name]);
        }
    }
}
