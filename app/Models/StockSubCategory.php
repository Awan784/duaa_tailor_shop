<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockSubCategory extends Model
{
    use SoftDeletes;
    protected $table = 'stock_sub_category';
    protected $fillable = ['cat_id','name'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(StockCategory::class, 'cat_id');
    }
}
