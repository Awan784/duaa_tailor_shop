<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRefill extends Model
{
    protected $fillable = [
        'stock_id',
        'warehouse_id',
        'user_id',
        'quantity',
        'refilled_on',
    ];

    protected $casts = [
        'refilled_on' => 'date',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
