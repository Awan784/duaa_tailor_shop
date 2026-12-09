<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleWorkLog extends Model
{
    protected $fillable = [
        'sale_id',
        'work_order_id',
        'stage',
        'user_id',
        'price',
        'images',
        'notes',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function workOrder()
    {
        return $this->belongsTo(SaleWorkOrder::class, 'work_order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getImagesListAttribute(): array
    {
        if (empty($this->images)) {
            return [];
        }
        $decoded = json_decode($this->images, true);
        return is_array($decoded) ? array_values(array_filter($decoded)) : [];
    }
}
