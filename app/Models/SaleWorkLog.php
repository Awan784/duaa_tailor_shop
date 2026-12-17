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
        'paid_at',
        'ledger_id',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function ledger()
    {
        return $this->belongsTo(Ledger::class, 'ledger_id');
    }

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
