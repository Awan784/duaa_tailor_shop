<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Stock;
use App\Models\StockWarehouse;
use App\Models\User;
use Illuminate\Http\Request;

class ProfitLossReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless((int) auth()->user()?->user_type === User::TYPE_ADMIN, 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        return view('admin.report.profit_loss', $this->buildReport($request));
    }

    public function print(Request $request)
    {
        return view('admin.report.profit_loss_print', $this->buildReport($request, true));
    }

    private function buildReport(Request $request, bool $requireFilters = false): array
    {
        $validated = $request->validate([
            'from_date' => [$requireFilters ? 'required' : 'nullable', 'date'],
            'to_date' => [$requireFilters ? 'required' : 'nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $fromDate = $validated['from_date'] ?? '';
        $toDate = $validated['to_date'] ?? '';
        $rows = collect();
        $totals = $this->emptyTotals();
        $rangeLabel = null;
        $hasReport = $fromDate !== '' && $toDate !== '';

        if ($hasReport) {
            $sales = Sale::with(['customer', 'workLogs', 'ledger'])
                ->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $toDate)
                ->orderByDesc('id')
                ->get();

            $rows = $sales->map(fn (Sale $sale) => $this->buildSaleRow($sale));
            foreach ($rows as $row) {
                $totals['invoices']++;
                $totals['stock_cost'] += $row['stock_cost'];
                $totals['sale_price'] += $row['sale_price'];
                $totals['cutter'] += $row['cutter'];
                $totals['stitcher'] += $row['stitcher'];
                $totals['checker'] += $row['checker'];
                $totals['stitching'] += $row['stitching'];
                $totals['invoice_total'] += $row['invoice_total'];
                $totals['converted_total'] += (float) ($row['converted_total'] ?? 0);
                $totals['cash_received'] += $row['cash_received'];
                $totals['profit'] += $row['profit'];
            }

            $rangeLabel = \Carbon\Carbon::parse($fromDate)->format('d M Y')
                .' - '
                .\Carbon\Carbon::parse($toDate)->format('d M Y');
        }

        return compact('fromDate', 'toDate', 'rows', 'totals', 'rangeLabel', 'hasReport');
    }

    private function buildSaleRow(Sale $sale): array
    {
        $products = json_decode($sale->products ?? '[]', true) ?: [];
        $productIds = collect($products)->pluck('product_id')->filter()->unique()->values();
        $stocks = Stock::with('warehouseStocks')->whereIn('id', $productIds)->get()->keyBy('id');

        $items = [];
        $stockCost = 0.0;

        foreach ($products as $product) {
            $stock = $stocks->get((int) ($product['product_id'] ?? 0));
            $qty = (float) ($product['quantity'] ?? 0);
            $saleUnit = (float) ($product['unit_price'] ?? 0);
            $saleLine = (float) ($product['sub_total'] ?? ($qty * $saleUnit));
            $costUnit = $this->purchasePrice($stock, $sale->warehouse_id);
            $costLine = $qty * $costUnit;
            $stockCost += $costLine;

            $items[] = [
                'name' => $stock->name ?? ('Item #'.($product['product_id'] ?? '-')),
                'sku' => $product['sku'] ?? ($stock->sku ?? '-'),
                'qty' => $qty,
                'cost_unit' => $costUnit,
                'cost_total' => $costLine,
                'sale_unit' => $saleUnit,
                'sale_total' => $saleLine,
            ];
        }

        $cutter = $this->stageCost($sale, 'cutter');
        $stitcher = $this->stageCost($sale, 'stitcher');
        $checker = $this->stageCost($sale, 'checker');
        $stitching = $cutter + $stitcher + $checker;
        $salePrice = (float) $sale->net_total;
        $invoiceTotal = $salePrice + $stitching;
        $convertedTotal = $sale->convertedInvoiceTotal();
        $cashReceived = (float) $sale->ledgerAmount();
        $profitBase = $convertedTotal !== null ? $convertedTotal : $invoiceTotal;
        $profit = $cashReceived - $profitBase;

        return [
            'id' => $sale->id,
            'bill_no' => $sale->bill_no,
            'customer' => $sale->customer->name ?? '-',
            'date' => $sale->date,
            'status' => $sale->status,
            'labour_cost' => (float) $sale->labour_cost,
            'discount' => (float) $sale->discount,
            'sub_total' => (float) $sale->sub_total,
            'items' => $items,
            'stock_cost' => $stockCost,
            'sale_price' => $salePrice,
            'cutter' => $cutter,
            'stitcher' => $stitcher,
            'checker' => $checker,
            'stitching' => $stitching,
            'invoice_total' => $invoiceTotal,
            'converted_total' => $convertedTotal,
            'ksa_rate' => $sale->ksa_rate,
            'cash_received' => $cashReceived,
            'profit' => $profit,
        ];
    }

    private function purchasePrice(?Stock $stock, $warehouseId): float
    {
        if (!$stock) {
            return 0.0;
        }

        if ($warehouseId) {
            $warehousePrice = $stock->warehouseStocks
                ->firstWhere('warehouse_id', (int) $warehouseId)
                ?->purchase_price;

            if ($warehousePrice === null) {
                $warehousePrice = StockWarehouse::where('stock_id', $stock->id)
                    ->where('warehouse_id', $warehouseId)
                    ->value('purchase_price');
            }

            if ($warehousePrice !== null && $warehousePrice !== '') {
                return (float) $warehousePrice;
            }
        }

        return (float) ($stock->purchase_price ?? 0);
    }

    private function stageCost(Sale $sale, string $stage): float
    {
        return (float) $sale->workLogs
            ->where('status', 'completed')
            ->where('stage', $stage)
            ->sum('price');
    }

    private function emptyTotals(): array
    {
        return [
            'invoices' => 0,
            'stock_cost' => 0.0,
            'sale_price' => 0.0,
            'cutter' => 0.0,
            'stitcher' => 0.0,
            'checker' => 0.0,
            'stitching' => 0.0,
            'invoice_total' => 0.0,
            'converted_total' => 0.0,
            'cash_received' => 0.0,
            'profit' => 0.0,
        ];
    }
}
