<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockWarehouse extends Model
{
    protected $table = 'stock_warehouse';

    protected $fillable = ['stock_id', 'warehouse_id', 'quantity', 'purchase_price'];

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
