<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;

class Sale extends Model
{
    use SoftDeletes;
    protected $table = 'sales';
    protected $fillable = ['customer_id', 'tailor_id', 'date', 'bill_no', 'status', 'products', 'sub_total', 'labour_cost', 'discount', 'net_total', 'ksa_rate', 'converted_total', 'description', 'images', 'created_by', 'warehouse_id'];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function ledger()
    {
        return $this->hasMany(Ledger::class, 'sale_id');
    }

    public function shipments()
    {
        return $this->belongsToMany(Shipment::class, 'shipment_sale')->withTimestamps();
    }

    public function workOrder()
    {
        return $this->hasOne(SaleWorkOrder::class, 'sale_id');
    }

    public function workLogs()
    {
        return $this->hasMany(SaleWorkLog::class, 'sale_id')->orderBy('id');
    }
    public function ledgerAmount()
    {
        return $this->ledger->sum('amount');
    }

    public function stitchingCost(): float
    {
        return (float) ($this->workLogs ?? collect())
            ->where('status', 'completed')
            ->sum('price');
    }

    public function invoiceTotal(): float
    {
        return (float) $this->net_total + $this->stitchingCost();
    }

    public function hasKsaConversion(): bool
    {
        return (float) $this->ksa_rate > 0;
    }

    public function convertedInvoiceTotal(): ?float
    {
        if (!$this->hasKsaConversion()) {
            return $this->converted_total !== null ? (float) $this->converted_total : null;
        }

        return round($this->invoiceTotal() / (float) $this->ksa_rate, 2);
    }
    public function getProducts()
    {
        $products = json_decode($this->products, true);
        $productDetails = [];
        if ($products) {
            foreach ($products as $product) {
                $stock = Stock::with('warehouseStocks')->find($product['product_id']);
                if ($stock) {
                    $productDetails[] = [
                        'product_id' => $product['product_id'],
                        'name' => $stock->name,
                        'remaining_quantities' => $stock->remaining_quantity($this->warehouse_id),
                        'quantity' => $product['quantity'],
                        'unit_price' => $product['unit_price'],
                        'sub_total' => $product['sub_total'],
                        'sku' => $product['sku'] ?? 'undefined',
                        'type' => $product['type'] ?? ((int) $stock->expense === 1 ? 'expense' : 'product'),
                    ];
                }
            }
        }

        return $productDetails;
    }
}
