<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleWorkLog;
use App\Models\SaleWorkOrder;
use App\Models\User;
use App\Services\SaleWorkOrderService;
use Illuminate\Http\Request;

class WorkOrderController extends Controller
{
    public function __construct(protected SaleWorkOrderService $service)
    {
        $this->middleware('auth');
        $this->middleware('worker');
    }

    public function index()
    {
        $user = auth()->user();
        $stage = $user->workerStage();

        $jobs = SaleWorkOrder::with(['sale.customer', 'cutter', 'stitcher', 'checker'])
            ->where('current_stage', $stage)
            ->where(function ($q) use ($user, $stage) {
                if ($stage === SaleWorkOrder::STAGE_CUTTER) {
                    $q->where('cutter_id', $user->id);
                } elseif ($stage === SaleWorkOrder::STAGE_STITCHER) {
                    $q->where('stitcher_id', $user->id);
                } else {
                    $q->where('checker_id', $user->id);
                }
            })
            ->latest()
            ->get();

        return view('work.index', compact('jobs', 'user'));
    }

    public function history()
    {
        $user = auth()->user();

        $logs = SaleWorkLog::with(['sale.customer', 'workOrder'])
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $totalJobs = $logs->count();
        $totalPrice = (float) $logs->sum('price');

        return view('work.history', compact('logs', 'user', 'totalJobs', 'totalPrice'));
    }

    public function show($id)
    {
        $user = auth()->user();
        $order = SaleWorkOrder::with([
            'sale.customer',
            'logs.user',
            'cutter',
            'stitcher',
            'checker',
        ])->findOrFail($id);

        $this->authorizeJob($order, $user);

        $sale = $order->sale;
        $products = $sale ? $sale->getProducts() : [];
        $stockImages = $this->collectStockImages($sale);

        $nextUsers = collect();
        if ($user->workerStage() === SaleWorkOrder::STAGE_CUTTER) {
            $nextUsers = User::stitchers();
        } elseif ($user->workerStage() === SaleWorkOrder::STAGE_STITCHER) {
            $nextUsers = User::checkers();
        }

        return view('work.show', compact('order', 'sale', 'products', 'stockImages', 'nextUsers', 'user'));
    }

    public function complete(Request $request, $id)
    {
        $user = auth()->user();
        $order = SaleWorkOrder::findOrFail($id);
        $this->authorizeJob($order, $user);

        $isCutter = $user->workerStage() === SaleWorkOrder::STAGE_CUTTER;

        $rules = [
            // Cutter price is optional (especially after stitcher return)
            'price' => ($isCutter ? 'nullable' : 'required') . '|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'images' => 'required|array|min:1',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];

        if (in_array($user->workerStage(), [SaleWorkOrder::STAGE_CUTTER, SaleWorkOrder::STAGE_STITCHER], true)) {
            $rules['next_user_id'] = 'required|exists:users,id';
        }

        $request->validate($rules);

        try {
            $this->service->completeStage(
                $order,
                $user,
                (float) ($request->input('price', 0) ?: 0),
                $request->file('images', []),
                $request->notes,
                $request->filled('next_user_id') ? (int) $request->next_user_id : null
            );
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('work.index')->with('success', 'Job submitted successfully.');
    }

    public function returnToCutter(Request $request, $id)
    {
        $user = auth()->user();
        $order = SaleWorkOrder::findOrFail($id);
        $this->authorizeJob($order, $user);

        if ($user->workerStage() !== SaleWorkOrder::STAGE_STITCHER) {
            return back()->withErrors(['error' => 'Only stitcher can return jobs to cutter.']);
        }

        $request->validate([
            'notes' => 'required|string|max:1000',
            'images' => 'required|array|min:1',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        try {
            $this->service->returnToCutter(
                $order,
                $user,
                $request->file('images', []),
                $request->notes
            );
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        return redirect()->route('work.index')->with('success', 'Job returned to cutter.');
    }

    protected function authorizeJob(SaleWorkOrder $order, User $user): void
    {
        $stage = $user->workerStage();
        $ok = $order->current_stage === $stage && match ($stage) {
            SaleWorkOrder::STAGE_CUTTER => (int) $order->cutter_id === (int) $user->id,
            SaleWorkOrder::STAGE_STITCHER => (int) $order->stitcher_id === (int) $user->id,
            SaleWorkOrder::STAGE_CHECKER => (int) $order->checker_id === (int) $user->id,
            default => false,
        };

        if (!$ok) {
            abort(403, 'Job not available.');
        }
    }

    protected function collectStockImages(?Sale $sale): array
    {
        if (!$sale) {
            return [];
        }

        $items = [];
        $products = json_decode($sale->products, true) ?: [];
        foreach ($products as $product) {
            $stock = \App\Models\Stock::find($product['product_id'] ?? null);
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
                'images' => $images,
            ];
        }
        return $items;
    }
}
