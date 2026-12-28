<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Stock extends Model
{
    use SoftDeletes;
    protected $table = 'stocks';
    protected $fillable = ['name', 'quantity', 'purchase_price', 'sub_category','ware_house', 'sale_price', 'sku', 'category_id', 'unit_id', 'date', 'detail','images', 'expense', 'warehouse_id'];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function warehouseStocks()
    {
        return $this->hasMany(StockWarehouse::class, 'stock_id');
    }

    public function refills()
    {
        return $this->hasMany(StockRefill::class, 'stock_id');
    }

    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class, 'stock_warehouse', 'stock_id', 'warehouse_id')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function category()
    {
        return $this->belongsTo(StockCategory::class, 'category_id');
    }

    public function unit()
    {
        return $this->belongsTo(StockUnit::class, 'unit_id');
    }

    public function sale_quantity()
    {
        return Sale::selectRaw('SUM(
            JSON_UNQUOTE(JSON_EXTRACT(products, CONCAT("$[", seq.n - 1, "].quantity")))
        ) as total_quantity')
        ->crossJoin(DB::raw('(SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) seq'))
        ->whereRaw('JSON_EXTRACT(products, CONCAT("$[", seq.n - 1, "].product_id")) = ?', [$this->id])
        ->value('total_quantity') ?? 0;
    }

    /**
     * Total qty across warehouses, or qty for one warehouse.
     */
    public function remaining_quantity($warehouseId = null)
    {
        if ($warehouseId) {
            $row = $this->warehouseStocks->firstWhere('warehouse_id', (int) $warehouseId)
                ?? $this->warehouseStocks()->where('warehouse_id', $warehouseId)->first();

            return $row ? (float) $row->quantity : 0;
        }

        if ($this->relationLoaded('warehouseStocks') && $this->warehouseStocks->isNotEmpty()) {
            return (float) $this->warehouseStocks->sum('quantity');
        }

        $pivotSum = (float) $this->warehouseStocks()->sum('quantity');
        if ($pivotSum > 0 || $this->warehouseStocks()->exists()) {
            return $pivotSum;
        }

        return (float) ($this->quantity ?? 0);
    }

    public function syncTotalQuantity(): void
    {
        $this->quantity = (float) $this->warehouseStocks()->sum('quantity');
        $this->save();
    }

    /**
     * Purchase price for a warehouse (falls back to stock-level price).
     */
    public function warehousePurchasePrice($warehouseId = null): float
    {
        if ($warehouseId) {
            $row = $this->relationLoaded('warehouseStocks')
                ? $this->warehouseStocks->firstWhere('warehouse_id', (int) $warehouseId)
                : $this->warehouseStocks()->where('warehouse_id', $warehouseId)->first();

            if ($row && is_numeric($row->purchase_price)) {
                return (float) $row->purchase_price;
            }
        }

        return (float) ($this->purchase_price ?? 0);
    }

    /**
     * Sync warehouse qty + purchase price.
     * Accepts either:
     * - warehouse_data[id][quantity|purchase_price]
     * - warehouse_qty[id] + warehouse_price[id] (legacy)
     */
    public function syncWarehouseQuantities(array $warehouseData, array $warehousePrices = []): void
    {
        // Normalize: if values are scalars, treat as qty map + optional price map
        $isNested = false;
        foreach ($warehouseData as $value) {
            if (is_array($value)) {
                $isNested = true;
                break;
            }
        }

        if ($isNested) {
            foreach ($warehouseData as $warehouseId => $row) {
                $warehouseId = (int) $warehouseId;
                if ($warehouseId <= 0 || !is_array($row)) {
                    continue;
                }
                $qty = is_numeric($row['quantity'] ?? null) ? (float) $row['quantity'] : 0;
                $price = is_numeric($row['purchase_price'] ?? null) ? (float) $row['purchase_price'] : 0;

                StockWarehouse::updateOrCreate(
                    ['stock_id' => $this->id, 'warehouse_id' => $warehouseId],
                    ['quantity' => $qty, 'purchase_price' => $price]
                );
            }
        } else {
            foreach ($warehouseData as $warehouseId => $qty) {
                $warehouseId = (int) $warehouseId;
                if ($warehouseId <= 0) {
                    continue;
                }
                $qty = is_numeric($qty) ? (float) $qty : 0;
                $price = is_numeric($warehousePrices[$warehouseId] ?? null)
                    ? (float) $warehousePrices[$warehouseId]
                    : 0;

                StockWarehouse::updateOrCreate(
                    ['stock_id' => $this->id, 'warehouse_id' => $warehouseId],
                    ['quantity' => $qty, 'purchase_price' => $price]
                );
            }
        }

        // Keep stock-level purchase_price as first non-zero warehouse price (legacy/reports)
        $firstPrice = $this->warehouseStocks()
            ->where('purchase_price', '>', 0)
            ->orderBy('warehouse_id')
            ->value('purchase_price');
        if ($firstPrice !== null) {
            $this->purchase_price = $firstPrice;
        }

        $this->syncTotalQuantity();
    }

    /**
     * Adjust qty in a warehouse by delta (+ restore, - deduct).
     */
    public static function adjustWarehouseQuantity($stockId, $warehouseId, $delta): void
    {
        $stock = static::find($stockId);
        if (!$stock) {
            return;
        }

        $delta = (float) $delta;

        if (!$warehouseId) {
            $stock->quantity = max(0, (float) $stock->quantity + $delta);
            $stock->save();
            return;
        }

        $row = StockWarehouse::firstOrCreate(
            ['stock_id' => $stockId, 'warehouse_id' => $warehouseId],
            ['quantity' => 0]
        );

        $row->quantity = max(0, (float) $row->quantity + $delta);
        $row->save();

        $stock->syncTotalQuantity();
    }
}
