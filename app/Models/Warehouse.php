<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    use SoftDeletes;

    protected $table = 'warehouses';

    protected $fillable = ['name'];

    public function stocks()
    {
        return $this->belongsToMany(Stock::class, 'stock_warehouse', 'warehouse_id', 'stock_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }
}
