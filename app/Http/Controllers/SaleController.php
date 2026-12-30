<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Customer;
use App\Models\Tailor;
use App\Models\Stock;
use App\Models\Ledger;
use App\Models\StockCategory;
use App\Models\StockSubCategory;
use App\Models\Warehouse;
use App\Models\User;
use App\Models\SaleWorkOrder;
use App\Models\Airway;
use App\Models\Shipment;
use App\Services\SaleWorkOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function __construct(protected SaleWorkOrderService $workOrderService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'status' => ['nullable', 'in:all,Inprocessing,Completed,Shipment,Delivered'],
        ]);
        $sku = trim((string) $request->query('sku', ''));
        $airway = trim((string) $request->query('airway', ''));
        $status = $filters['status'] ?? 'all';
        $isAdmin = (int) auth()->user()->user_type === User::TYPE_ADMIN;
        if (!$isAdmin && $status === 'Delivered') {
            $status = 'all';
        }

        $totalData = Sale::query()
            ->with(['customer', 'workOrder.cutter', 'workOrder.stitcher', 'workOrder.checker', 'workLogs', 'ledger', 'shipments'])
            ->when($filters['from_date'] ?? null, function ($q, $fromDate) {
                $q->whereDate('date', '>=', $fromDate);
            })
            ->when($filters['to_date'] ?? null, function ($q, $toDate) {
                $q->whereDate('date', '<=', $toDate);
            })
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($airway !== '', function ($q) use ($airway) {
                $q->whereHas('shipments', function ($shipmentQuery) use ($airway) {
                    $shipmentQuery->where('shipment_number', 'like', '%'.$airway.'%');
                });
            })
            ->when($sku !== '', function ($q) use ($sku) {
                $q->where(function ($skuQuery) use ($sku) {
                    // Primary filter: SKU stored in sales.products JSON (most reliable for this screen)
                    $skuQuery->whereRaw(
                        'JSON_SEARCH(products, "one", ?, NULL, "$[*].sku") IS NOT NULL',
                        [$sku]
                    );

                    // Fallback: if older sales items don't include sku in JSON,
                    // match via product_id by resolving sku to stocks.id
                    $stockId = Stock::where('sku', $sku)->value('id');
                    if ($stockId) {
                        $skuQuery->orWhereRaw(
                            'JSON_SEARCH(products, "one", ?, NULL, "$[*].product_id") IS NOT NULL',
                            [(string) $stockId]
                        );
                    }
                });
            })
            ->orderByDesc('id')
            ->orderByDesc('created_at')
            ->get();

        // Manually load users if relationship doesn't work
        $userIds = $totalData->pluck('created_by')->filter()->unique();
        $users = User::whereIn('id', $userIds)->get()->keyBy('id');

        // Attach users to sales
        $totalData->each(function ($sale) use ($users) {
            if ($sale->created_by && isset($users[$sale->created_by])) {
                $sale->createdByUser = $users[$sale->created_by];
            }
        });

        $workerOptions = collect([
            'cutter' => User::cutters(),
            'stitcher' => User::stitchers(),
            'checker' => User::checkers(),
        ])->map(fn ($users) => $users->map(fn (User $user) => [
            'id' => $user->id,
            'label' => $user->name.($user->phone ? ' ('.$user->phone.')' : ''),
        ])->values())->all();

        $stats = [
            'total' => $totalData->count(),
            'inProcessing' => $totalData->where('status', 'Inprocessing')->count(),
            'completed' => $totalData->whereIn('status', ['Completed', 'Shipment', 'Delivered'])->count(),
            'netTotal' => (float) $totalData->sum(fn ($s) => $s->invoiceTotal()),
            'workCutting' => $totalData->filter(fn ($s) => optional($s->workOrder)->current_stage === 'cutter')->count(),
            'workStitching' => $totalData->filter(fn ($s) => optional($s->workOrder)->current_stage === 'stitcher')->count(),
            'workChecking' => $totalData->filter(fn ($s) => optional($s->workOrder)->current_stage === 'checker')->count(),
            'workDone' => $totalData->filter(fn ($s) => optional($s->workOrder)->current_stage === 'work_completed')->count(),
        ];

        $airways = Airway::orderBy('airway_number')->get();

        return view('admin.sales.index', compact('totalData', 'sku', 'airway', 'status', 'workerOptions', 'stats', 'airways') + [
            'fromDate' => $filters['from_date'] ?? '',
            'toDate' => $filters['to_date'] ?? '',
        ]);
    }


    public function print($id)
    {
        $sale = Sale::with(['customer', 'workLogs'])->findOrFail($id);

        return view('admin.sales.agreement', compact('sale'));
    }

    public function agreement($id)
    {
        $sale = Sale::with(['customer', 'workLogs'])->findOrFail($id);

        return view('admin.sales.agreement', compact('sale'));
    }

    public function sizes($id)
    {
        $sale = Sale::with('customer')->findOrFail($id);

        return view('admin.sales.sizes', compact('sale'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $customers = Customer::latest()->get();
        $category = StockCategory::latest()->get();
        $stocks = Stock::where('expense', 0)->latest()->get();
        $expense = Stock::where('expense', 1)->latest()->get();
        $tailors = Tailor::latest()->get();
        $last = Sale::orderBy('id', 'desc')->first();
        if ($last) {
            preg_match('/\d+/', $last->bill_no, $matches);
            $bill_no = "DUAA-" . ($matches[0] + 1);
        } else {
            $bill_no = "DUAA-1000";
        }
        $warehouses = Warehouse::orderBy('name')->get();
        $cutters = User::cutters();
        return view('admin.sales.create', compact('customers', 'tailors', 'stocks', 'bill_no', 'expense', 'category', 'warehouses', 'cutters'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $requestData = $request->except(['cutter_id', 'invoice_mode', 'category_id', 'sub_category']);
        $lines = $this->preparedSaleLines($request);
        if ($lines === []) {
            $message = $request->input('invoice_mode') === 'without_product'
                ? 'Add at least one expense.'
                : 'Add at least one product.';
            return back()->withErrors(['products' => $message])->withInput();
        }
        $requestData['products'] = json_encode($lines);
        if ($request->input('invoice_mode') === 'without_product') {
            $requestData['warehouse_id'] = null;
        }
        // Ensure created_by is set to the authenticated user's ID
        $requestData['created_by'] = auth()->id();
        $sale = Sale::create($requestData);

        // Double-check: if created_by wasn't saved, set it explicitly
        if (!$sale->created_by && auth()->check()) {
            $sale->created_by = auth()->id();
            $sale->save();
        }

        if ($request->filled('cutter_id')) {
            $this->workOrderService->assignCutter($sale, (int) $request->cutter_id);
        } else {
            $this->workOrderService->ensureOrder($sale);
        }

        // stock quantity - deduct from selected warehouse
        $warehouseId = $sale->warehouse_id;
        if ($warehouseId) {
            foreach ($lines as $product) {
                if (($product['type'] ?? 'product') === 'expense') {
                    continue;
                }
                Stock::adjustWarehouseQuantity(
                    $product['product_id'],
                    $warehouseId,
                    -1 * (float) $product['quantity']
                );
            }
        }
        if ($requestData['cash_received'] > 0) {
            Ledger::create([
                "sale_id" => $sale->id,
                "customer_id" => $sale->customer_id,
                "tailor_id" => $sale->tailor_id,
                "total_price" => $sale->net_total,
                "amount" => $requestData['cash_received'],
                "transaction_type" => "debit",
                "detail" => "sale order",
            ]);
        }
        session()->flash('print', true);
        session()->flash('print__link', route('sales.print', $sale->id));
        return redirect()->route('sales.index');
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
        $category = StockCategory::latest()->get();
        $customers = Customer::latest()->get();
        $stocks = Stock::where('expense', 0)->latest()->get();
        $expense = Stock::where('expense', 1)->latest()->get();
        $tailors = Tailor::latest()->get();
        $edit = Sale::find($id);

        $warehouses = Warehouse::orderBy('name')->get();
        $cutters = User::cutters();
        $edit->load('workOrder');
        return view('admin.sales.update', compact('category', 'customers', 'tailors', 'stocks', 'edit', 'expense', 'warehouses', 'cutters'));
    }

    public function assignCutter(Request $request, $id)
    {
        $request->merge([
            'role' => SaleWorkOrder::STAGE_CUTTER,
            'user_id' => $request->input('cutter_id'),
        ]);

        return $this->assignWorker($request, $id);
    }

    public function assignWorker(Request $request, $id)
    {
        abort_unless((int) auth()->user()->user_type === User::TYPE_ADMIN, 403);

        $validated = $request->validate([
            'role' => [
                'required',
                Rule::in([
                    SaleWorkOrder::STAGE_CUTTER,
                    SaleWorkOrder::STAGE_STITCHER,
                    SaleWorkOrder::STAGE_CHECKER,
                ]),
            ],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $assignee = User::findOrFail($validated['user_id']);
        if (!$assignee->canPerformStage($validated['role'])) {
            return back()->withErrors(['user_id' => 'Selected user cannot perform this stage.']);
        }

        $sale = Sale::findOrFail($id);

        try {
            $this->workOrderService->assignStage($sale, $validated['role'], (int) $assignee->id);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withErrors(['user_id' => $e->getMessage()]);
        }

        $label = match ($validated['role']) {
            SaleWorkOrder::STAGE_STITCHER => 'Stitcher',
            SaleWorkOrder::STAGE_CHECKER => 'Checker',
            default => 'Cutter',
        };
        $message = $label.' assigned.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function returnWork(Request $request, $id)
    {
        abort_unless((int) auth()->user()->user_type === User::TYPE_ADMIN, 403);

        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $sale = Sale::findOrFail($id);

        try {
            $order = $this->workOrderService->adminReturn($sale, $validated['notes']);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withErrors(['notes' => $e->getMessage()]);
        }

        $message = match ($order->current_stage) {
            SaleWorkOrder::STAGE_CUTTER => 'Job returned to the cutter.',
            SaleWorkOrder::STAGE_STITCHER => 'Job returned to the stitcher.',
            SaleWorkOrder::STAGE_CUTTER_RETURNED => 'Job returned. Assign a cutter, stitcher, or checker again.',
            default => 'Job returned.',
        };

        return back()->with('success', $message);
    }

    public function workTimeline($id)
    {
        $sale = Sale::with([
            'customer',
            'workOrder.cutter',
            'workOrder.stitcher',
            'workOrder.checker',
            'workLogs.user',
        ])->findOrFail($id);

        $order = $sale->workOrder;
        $sizes = collect(SaleWorkOrder::SIZE_FIELDS)
            ->map(fn ($label, $field) => [
                'label' => $label,
                'value' => $order?->sizes[$field] ?? null,
            ])
            ->filter(fn ($size) => filled($size['value']))
            ->values();
        $logs = $sale->workLogs->map(function ($log) {
            return [
                'stage' => $log->stage,
                'status' => $log->status,
                'user' => $log->user->name ?? '-',
                'price' => $log->price,
                'notes' => $log->notes,
                'images' => $log->images_list,
                'completed_at' => optional($log->completed_at)->format('Y-m-d H:i'),
                'created_at' => optional($log->created_at)->format('Y-m-d H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'bill_no' => $sale->bill_no,
            'customer' => $sale->customer->name ?? '-',
            'stage' => $order?->current_stage,
            'stage_label' => $order?->stageLabel() ?? 'Not Assigned',
            'cutter' => $order?->cutter?->name,
            'stitcher' => $order?->stitcher?->name,
            'checker' => $order?->checker?->name,
            'sizes' => $sizes,
            'logs' => $logs,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, $id)
    {
        $requestData = $request->except(['invoice_mode', 'category_id', 'sub_category', '_method', '_token']);

        $sale = Sale::find($id);

        $newProducts = $this->preparedSaleLines($request);
        if ($newProducts === []) {
            $message = $request->input('invoice_mode') === 'without_product'
                ? 'Add at least one expense.'
                : 'Add at least one product.';
            return back()->withErrors(['products' => $message])->withInput();
        }
        if ($request->input('invoice_mode') === 'without_product') {
            $requestData['warehouse_id'] = null;
        }

        // Get existing products associated with the sale
        $existingProducts = json_decode($sale->products, true) ?? [];
        $existingProducts = collect($existingProducts);
        $existingProductsById = $existingProducts->keyBy('product_id');

        // Preserve SKU for existing products if not passed from frontend
        foreach ($newProducts as &$newProduct) {
            $productId = $newProduct['product_id'];
            if (isset($existingProductsById[$productId]) && empty($newProduct['sku'])) {
                $newProduct['sku'] = $existingProductsById[$productId]['sku'] ?? null;
            }
        }
        unset($newProduct);

        $oldWarehouseId = $sale->warehouse_id;
        $newWarehouseId = array_key_exists('warehouse_id', $requestData)
            ? $requestData['warehouse_id']
            : $oldWarehouseId;

        // Restore qty to previous warehouse, then deduct from current warehouse
        foreach ($existingProducts as $existingProduct) {
            if (($existingProduct['type'] ?? 'product') === 'expense' || !$oldWarehouseId) {
                continue;
            }
            Stock::adjustWarehouseQuantity(
                $existingProduct['product_id'],
                $oldWarehouseId,
                (float) $existingProduct['quantity']
            );
        }

        foreach ($newProducts as $newProduct) {
            if (($newProduct['type'] ?? 'product') === 'expense' || !$newWarehouseId) {
                continue;
            }
            Stock::adjustWarehouseQuantity(
                $newProduct['product_id'],
                $newWarehouseId,
                -1 * (float) $newProduct['quantity']
            );
        }

        $requestData['products'] = json_encode($newProducts);
        $sale->update($requestData);

        return redirect()->route('sales.index');
    }

    public function updateOld(Request $request, $id)
    {
        $requestData = $request->all();

        $sale = Sale::find($id);
        // Decode the new products data from the request
        $newProducts = json_decode($requestData['products'], true);

        // Get existing products associated with the sale
        $existingProducts = $sale->products; // Assuming this relationship/method gives you the associated products
        // Decode the JSON data into a PHP array
        $existingProducts = json_decode($existingProducts, true);
        // Convert the array to a Laravel Collection
        $existingProducts = collect($existingProducts);

        // Create arrays for easy comparison
        $existingProductsById = $existingProducts->keyBy('product_id');
        $newProductsById = collect($newProducts)->keyBy('product_id');

        // Handle existing products that are still in the sale
        foreach ($existingProductsById as $productId => $existingProduct) {
            if (isset($newProductsById[$productId])) {
                // Product exists in both old and new data
                $existingQuantity = $existingProduct['quantity'];
                $newQuantity = $newProductsById[$productId]['quantity'];

                if ($existingQuantity != $newQuantity) {
                    // Find the stock record by product ID
                    $stock = Stock::find($productId);

                    if ($stock) {
                        // Calculate the quantity difference
                        $quantityDifference = $newQuantity - $existingQuantity;

                        // Update stock based on the difference
                        if ($quantityDifference > 0) {
                            // Sale quantity increased, reduce stock
                            $stock->quantity -= $quantityDifference;
                        } elseif ($quantityDifference < 0) {
                            // Sale quantity decreased, increase stock
                            $stock->quantity += abs($quantityDifference);
                        }

                        // Ensure stock quantity does not go below zero
                        if ($stock->quantity < 0) {
                            $stock->quantity = 0;
                        }

                        // Save the updated stock record
                        $stock->save();
                    }
                }
            } else {
                // Product was removed from the sale, add back to stock
                $stock = Stock::find($productId);
                if ($stock) {
                    $stock->quantity += $existingProduct['quantity'];
                    $stock->save();
                }
            }
        }

        // Handle products that are newly added to the sale
        foreach ($newProductsById as $productId => $newProduct) {
            if (!isset($existingProductsById[$productId])) {
                // This product is newly added to the sale
                $stock = Stock::find($productId);

                if ($stock) {
                    // Reduce stock by the quantity of the new product
                    $stock->quantity -= $newProduct['quantity'];
                    // Ensure stock quantity does not go below zero
                    if ($stock->quantity < 0) {
                        $stock->quantity = 0;
                    }
                    $stock->save();
                }
            }
        }
        $sale->update($requestData);
        return redirect()->route('sales.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $sale = Sale::findOrFail($id);
            $sale->delete();

            return redirect()->route('sales.index')  // redirect to sales list
                ->with('success', 'Sale deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('sales.index')
                ->with('error', 'Error deleting sale: ' . $e->getMessage());
        }
    }

    public function Get($id)
    {
        $sale = Sale::find($id);
        $sale->ledgerAmount = $sale->ledgerAmount();
        return response()->json([
            'success' => true,
            'data' => $sale,
        ]);
    }
    public function convertPrice(Request $request, $id)
    {
        abort_unless((int) auth()->user()->user_type === User::TYPE_ADMIN, 403);

        $sale = Sale::with('workLogs')->findOrFail($id);
        $validated = $request->validate([
            'ksa_rate' => ['required', 'numeric', 'min:0.0001'],
        ]);

        $rate = (float) $validated['ksa_rate'];
        $sale->update([
            'ksa_rate' => $rate,
            'converted_total' => round($sale->invoiceTotal() / $rate, 2),
        ]);

        return redirect()->route('sales.index')->with('success', 'Converted price saved for '.$sale->bill_no.'.');
    }

    public function SaleStatusChange(Request $request)
    {
        $isAdmin = (int) auth()->user()->user_type === User::TYPE_ADMIN;
        abort_if(auth()->user()->isWorker(), 403);

        $validated = $request->validate([
            'saleId' => ['required', 'integer', 'exists:sales,id'],
            'status' => ['required', Rule::in($isAdmin
                ? ['Inprocessing', 'Completed', 'Shipment', 'Delivered']
                : ['Inprocessing', 'Completed', 'Shipment'])],
            'ksa_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:4096'],
            'airway_number' => ['required_if:status,Shipment', 'nullable', 'string', 'max:255', 'exists:airways,airway_number'],
            'shipment_date' => ['required_if:status,Shipment', 'nullable', 'date'],
        ]);

        $sale = Sale::with(['workLogs', 'customer', 'shipments', 'ledger'])->findOrFail($validated['saleId']);

        if (!$isAdmin && $sale->status === 'Delivered') {
            abort(403, 'Only admin can change a delivered invoice.');
        }

        DB::transaction(function () use ($sale, $validated, $request) {
            if ($request->filled('ksa_rate')) {
                $rate = (float) $validated['ksa_rate'];
                $sale->ksa_rate = $rate;
                $sale->converted_total = round($sale->invoiceTotal() / $rate, 2);
            } elseif (in_array($validated['status'], ['Completed', 'Shipment', 'Delivered'], true) && $sale->hasKsaConversion()) {
                $sale->converted_total = $sale->convertedInvoiceTotal();
            }

            if ($validated['status'] === 'Completed' && $request->hasFile('images')) {
                $existingImages = $sale->images ? json_decode($sale->images, true) : [];
                if (!is_array($existingImages)) {
                    $existingImages = [];
                }

                foreach ($request->file('images') as $file) {
                    $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
                    $file->move(public_path('uploads/images'), $filename);
                    $existingImages[] = 'uploads/images/'.$filename;
                }

                $sale->images = json_encode(array_values($existingImages));
            }

            $sale->status = $validated['status'];
            $sale->save();

            if ($validated['status'] === 'Shipment') {
                $this->syncSaleShipment(
                    $sale,
                    trim((string) $validated['airway_number']),
                    $validated['shipment_date']
                );
            }

            if ($validated['status'] === 'Delivered' && (float) ($validated['cash_received'] ?? 0) > 0) {
                $alreadyPaid = $sale->ledger()
                    ->where(function ($query) {
                        $query->where('detail', 'sale order')
                            ->orWhere('detail', 'sale order SAR');
                    })
                    ->exists();

                if (!$alreadyPaid) {
                    $converted = $sale->convertedInvoiceTotal();
                    Ledger::create([
                        'sale_id' => $sale->id,
                        'customer_id' => $sale->customer_id,
                        'total_price' => $converted ?? $sale->invoiceTotal(),
                        'amount' => $validated['cash_received'],
                        'transaction_type' => 'debit',
                        'detail' => $converted !== null ? 'sale order SAR' : 'sale order',
                    ]);
                }
            }
        });

        $message = match ($validated['status']) {
            'Completed' => $sale->bill_no.' marked as Complete Invoice.',
            'Shipment' => $sale->bill_no.' shipped. Airway saved as shipment track number.',
            'Delivered' => $sale->bill_no.' marked as Delivered.',
            default => $sale->bill_no.' status updated.',
        };

        return redirect()->route('sales.index')->with('success', $message);
    }

    private function syncSaleShipment(Sale $sale, string $airwayNumber, string $shipmentDate): void
    {
        if (!$sale->customer_id) {
            abort(422, 'This invoice has no customer, so a shipment cannot be created.');
        }

        $description = trim('Invoice '.$sale->bill_no.($sale->customer?->name ? ' · '.$sale->customer->name : ''));
        $existing = $sale->shipments()->first();

        if ($existing) {
            $existing->update([
                'customer_id' => $sale->customer_id,
                'shipment_number' => $airwayNumber,
                'shipment_date' => $shipmentDate,
                'description' => $existing->description ?: $description,
            ]);

            return;
        }

        $shipment = Shipment::create([
            'customer_id' => $sale->customer_id,
            'shipment_number' => $airwayNumber,
            'shipment_date' => $shipmentDate,
            'description' => $description,
            'created_by' => auth()->id(),
        ]);

        $shipment->sales()->sync([$sale->id]);
    }


    public function previewStockImages($id)
    {
        $sale = Sale::findOrFail($id);
        $products = json_decode($sale->products, true) ?: [];
        $items = [];

        foreach ($products as $product) {
            $stockId = $product['product_id'] ?? null;
            if (!$stockId) {
                continue;
            }

            $stock = Stock::find($stockId);
            if (!$stock) {
                continue;
            }

            $images = [];
            if (!empty($stock->images)) {
                $decoded = json_decode($stock->images, true);
                if (is_array($decoded)) {
                    $images = array_values(array_filter($decoded));
                }
            }

            $items[] = [
                'name' => $stock->name,
                'sku' => $product['sku'] ?? $stock->sku,
                'quantity' => $product['quantity'] ?? null,
                'images' => $images,
            ];
        }

        return response()->json([
            'success' => true,
            'bill_no' => $sale->bill_no,
            'items' => $items,
        ]);
    }

    public function uploadImages($id)
    {
        $sale = Sale::findOrFail($id);
        return view('admin.sales.upload', compact('sale'));
    }

    public function storeUploadedImages(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:4096',
        ]);

        $sale = Sale::findOrFail($request->sale_id);

        // Decode existing images from JSON (if any)
        $existingImages = $sale->images ? json_decode($sale->images, true) : [];
        $images = [];

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

                // Save in public/uploads/images/
                $file->move(public_path('uploads/images'), $filename);

                // Store relative path
                $images[] = 'uploads/images/' . $filename;
            }
        }

        // Merge new images with old ones
        $allImages = array_merge($existingImages, $images);

        // Save to DB as JSON
        $sale->images = json_encode($allImages);
        $sale->save();

        return redirect()->back()->with('success', 'Images uploaded successfully!');
    }


    public function uploadImagesOld(Request $request)
    {
        $request->validate([
            'sale_id' => 'required|exists:sales,id',
            'images.*' => 'required',
        ]);

        $sale = Sale::findOrFail($request->sale_id);


        // If column already has images, decode them
        $existingImages = $sale->images ? json_decode($sale->images, true) : [];

        // Upload new images
        foreach ($request->file('images') as $image) {
            $path = $image->store('sales_images', 'public');
            $existingImages[] = $path;
        }

        // Save JSON back to column
        $sale->images = json_encode($existingImages);
        $sale->save();

        return response()->json([
            'message' => 'Images uploaded successfully!',
            'images'  => $existingImages
        ]);
    }

    protected function preparedSaleLines(Request $request): array
    {
        $lines = json_decode($request->input('products', '[]'), true);
        if (!is_array($lines)) {
            $lines = [];
        }

        $lines = array_values(array_filter($lines, fn ($line) => is_array($line) && !empty($line['product_id'])));

        if ($request->input('invoice_mode') === 'without_product') {
            $lines = array_values(array_filter(
                $lines,
                fn ($line) => ($line['type'] ?? 'product') === 'expense'
            ));
        }

        return $lines;
    }
}
