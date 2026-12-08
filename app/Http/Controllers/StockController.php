<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockCategory;
use App\Models\StockSubCategory;
use App\Models\StockUnit;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $categoryId = $request->query('category_id');
        $subCategoryId = $request->query('sub_category');
        $warehouseId = $request->query('warehouse_id');
        $stockStatus = $request->query('stock_status', 'all');
        $search = trim((string) $request->query('search', ''));

        if (!in_array($stockStatus, ['all', 'in_stock', 'out_of_stock', 'low_stock'], true)) {
            $stockStatus = 'all';
        }

        $baseQuery = Stock::with(['category', 'warehouseStocks.warehouse'])
            ->where('expense', 0)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($subCategoryId, fn ($q) => $q->where('sub_category', $subCategoryId))
            ->when($warehouseId, function ($q) use ($warehouseId) {
                $q->whereHas('warehouseStocks', function ($wq) use ($warehouseId) {
                    $wq->where('warehouse_id', $warehouseId);
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('sku', 'like', '%' . $search . '%');
                });
            });

        // KPI cards (category/search scoped, ignore stock status so overview stays useful)
        $statsStocks = (clone $baseQuery)->latest()->get();
        $qtyFn = fn ($s) => (float) $s->remaining_quantity($warehouseId ?: null);
        $totalStockCount = $statsStocks->count();
        $inStockCount = $statsStocks->filter(fn ($s) => $qtyFn($s) > 0)->count();
        $outOfStockCount = $statsStocks->filter(fn ($s) => $qtyFn($s) <= 0)->count();
        $lowStockCount = $statsStocks->filter(function ($s) use ($qtyFn) {
            $qty = $qtyFn($s);
            return $qty > 0 && $qty <= 5;
        })->count();
        $availableCost = (float) $statsStocks->sum(function ($s) use ($qtyFn, $warehouseId) {
            $qty = $qtyFn($s);
            if ($qty <= 0) {
                return 0;
            }
            return $qty * $s->warehousePurchasePrice($warehouseId ?: null);
        });
        $availableQty = (float) $statsStocks->sum(function ($s) use ($qtyFn) {
            $qty = $qtyFn($s);
            return $qty > 0 ? $qty : 0;
        });

        $query = clone $baseQuery;
        if ($stockStatus === 'in_stock') {
            if ($warehouseId) {
                $query->whereHas('warehouseStocks', function ($wq) use ($warehouseId) {
                    $wq->where('warehouse_id', $warehouseId)->where('quantity', '>', 0);
                });
            } else {
                $query->where(function ($q) {
                    $q->whereHas('warehouseStocks', fn ($wq) => $wq->where('quantity', '>', 0))
                        ->orWhereRaw('CAST(IFNULL(quantity, 0) AS DECIMAL(12,3)) > 0');
                });
            }
        } elseif ($stockStatus === 'out_of_stock') {
            if ($warehouseId) {
                $query->whereDoesntHave('warehouseStocks', function ($wq) use ($warehouseId) {
                    $wq->where('warehouse_id', $warehouseId)->where('quantity', '>', 0);
                });
            } else {
                $query->whereRaw('CAST(IFNULL(quantity, 0) AS DECIMAL(12,3)) <= 0');
            }
        } elseif ($stockStatus === 'low_stock') {
            if ($warehouseId) {
                $query->whereHas('warehouseStocks', function ($wq) use ($warehouseId) {
                    $wq->where('warehouse_id', $warehouseId)
                        ->where('quantity', '>', 0)
                        ->where('quantity', '<=', 5);
                });
            } else {
                $query->whereRaw('CAST(quantity AS DECIMAL(12,3)) > 0 AND CAST(quantity AS DECIMAL(12,3)) <= 5');
            }
        }

        $totalData = $query->latest()->get();

        // Load subcategories for listed stocks to avoid N+1 queries
        $subCategoryIds = $totalData->pluck('sub_category')->filter(function ($value) {
            return $value !== null && $value !== '';
        })->unique()->values();

        if ($subCategoryIds->isNotEmpty()) {
            $subCategoryMap = StockSubCategory::whereIn('id', $subCategoryIds)->get()->keyBy('id');

            $totalData->each(function ($stock) use ($subCategoryMap) {
                if ($stock->sub_category) {
                    $id = is_numeric($stock->sub_category) ? (int) $stock->sub_category : $stock->sub_category;
                    if (isset($subCategoryMap[$id])) {
                        $stock->subcategory_name = $subCategoryMap[$id]->name;
                        $stock->subcategory = $subCategoryMap[$id];
                    }
                }
            });
        }

        $categories = StockCategory::orderBy('name')->get();
        $subCategories = StockSubCategory::orderBy('name')->get(['id', 'name', 'cat_id']);
        $warehouses = Warehouse::orderBy('name')->get();

        return view('admin.stocks.index', compact(
            'totalData',
            'categories',
            'subCategories',
            'warehouses',
            'categoryId',
            'subCategoryId',
            'warehouseId',
            'stockStatus',
            'search',
            'totalStockCount',
            'inStockCount',
            'outOfStockCount',
            'lowStockCount',
            'availableCost',
            'availableQty'
        ));
    }

    public function expense()
    {
        $totalData = Stock::where('expense', 1)->latest()->get();
        return view('admin.expense.index', compact('totalData'));
    }

    public function expenseCreate()
    {
        $categories = StockCategory::latest()->get();
        $units = StockUnit::latest()->get();
        $last = Stock::withTrashed()->latest()->first();
        if ($last) {
            // echo "sadasd";
            preg_match('/\d+/', $last->sku, $matches);
            $sku = "DC-" . ($matches[0] + 1);
        } else {
            $sku = "DC-1";
        }

        return view('admin.expense.create', compact('categories', 'units', 'sku'));
    }


    public function Report(Request $request)
    {
        $categories = StockCategory::latest()->get();
        $startDate  = $request->query('started_date');
        $endDate    = $request->query('ended_date');

        if (!($startDate && $endDate)) {
            return view('admin.report.stock', compact('categories'));
        }

        [$totalData, $totalPurchasePrice] = $this->buildStockReport($request);
        return view('admin.report.stock', compact('totalData', 'categories', 'totalPurchasePrice'));
    }

    private function buildStockReport(Request $request): array
    {
        $startDate = Carbon::parse($request->query('started_date'))->startOfDay();
        $endDate   = Carbon::parse($request->query('ended_date'))->endOfDay();
        $category  = $request->query('category');

        $query = Stock::with(['category', 'unit'])->whereBetween('created_at', [$startDate, $endDate]);
        if (!empty($category)) {
            $query->where('category_id', $category);
        }

        $totalData = $query->latest()->get();

        $totalPurchasePrice = $totalData->sum(function ($item) {
            $remaining = (float) $item->remaining_quantity();
            return $remaining * (float) $item->purchase_price;
        });

        return [$totalData, $totalPurchasePrice];
    }



    public function ReportPrint(Request $request)
    {
        $startDate = $request->query('started_date');
        $endDate   = $request->query('ended_date');

        if (!($startDate && $endDate)) {
            return "<script>window.close();</script>";
        }

        [$totalData, $totalPurchasePrice] = $this->buildStockReport($request);
        return view('admin.report.stock_report', compact('totalData', 'totalPurchasePrice'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = StockCategory::latest()->get();
        $units = StockUnit::latest()->get();
        $last = Stock::withTrashed()->latest()->first();
        if ($last) {
            // echo "sadasd";
            preg_match('/\d+/', $last->sku, $matches);
            $sku = "DC-" . ($matches[0] + 1);
        } else {
            $sku = "DC-1";
        }
        $warehouses = Warehouse::orderBy('name')->get();
        return view('admin.stocks.create', compact('categories', 'units', 'sku', 'warehouses'));
    }

    public function getSubCategories($categoryId)
    {
        $subcategories = StockSubCategory::where('cat_id', $categoryId)->get();
        return response()->json($subcategories);
    }


    public function getProducts($categoryId, $subCategoryId)
    {
        $warehouseId = request()->query('warehouse_id');

        $query = Stock::with('warehouseStocks')
            ->where('category_id', $categoryId)
            ->where('sub_category', $subCategoryId)
            ->where('expense', 0);

        if ($warehouseId) {
            $query->whereHas('warehouseStocks', function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)->where('quantity', '>', 0);
            });
        } else {
            $query->where('quantity', '>', 0);
        }

        $products = $query->get()->map(function ($product) use ($warehouseId) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sale_price' => $product->sale_price,
                'remaining_quantity' => $product->remaining_quantity($warehouseId ?: null),
                'purchase_price' => $product->warehousePurchasePrice($warehouseId ?: null),
                'sku' => $product->sku,
            ];
        });

        return response()->json($products);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->validate($request, [
            'sku' => 'required|unique:stocks',
            'warehouse_data' => 'array',
        ]);

        $requestData = $request->except(['warehouse_data', 'warehouse_qty', 'warehouse_price', 'images']);
        $images = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('uploads/images'), $filename);
                $images[] = 'uploads/images/' . $filename;
            }
        }
        $requestData['images'] = count($images) ? json_encode($images) : '';
        $requestData['warehouse_id'] = null;
        $requestData['quantity'] = 0;
        $requestData['purchase_price'] = 0;

        $stock = Stock::create($requestData);
        $stock->syncWarehouseQuantities($request->input('warehouse_data', []));

        return back();
    }
    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $edit = Stock::with('warehouseStocks')->find($id);
        $categories = StockCategory::latest()->get();
        $units = StockUnit::latest()->get();
        $subcategories = StockSubCategory::where('cat_id', $edit->category_id)->get();
        $warehouses = Warehouse::orderBy('name')->get();

        return view('admin.stocks.update', compact('edit', 'categories', 'units', 'subcategories', 'warehouses'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $this->validate($request, [
            'sku' => 'required|unique:stocks,sku,' . $id,
            'warehouse_data' => 'array',
        ]);

        $requestData = $request->except(['warehouse_data', 'warehouse_qty', 'warehouse_price', 'images', 'already_images', '_method', '_token']);
        $images = $request->input('already_images') ? json_decode($request->input('already_images')) : [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('uploads/images', 'public');
                $images[] = $path;
            }
        }
        $requestData['images'] = count($images) ? json_encode($images) : '';
        unset($requestData['quantity'], $requestData['warehouse_id'], $requestData['purchase_price']);

        $edit = Stock::find($id);
        $edit->update($requestData);
        $edit->syncWarehouseQuantities($request->input('warehouse_data', []));

        return redirect()->route('stocks.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $stocks = Stock::find($id);
        $stocks->delete();
        return redirect()->route('stocks.index');
    }
}
