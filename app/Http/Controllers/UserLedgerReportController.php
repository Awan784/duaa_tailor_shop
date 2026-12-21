<?php

namespace App\Http\Controllers;

use App\Models\Cash;
use App\Models\Ledger;
use App\Models\SaleWorkLog;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserLedgerReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReport($request);

        return view('admin.report.user_ledger', $data);
    }

    public function print(Request $request)
    {
        $data = $this->buildReport($request, true);

        return view('admin.report.user_ledger_print', $data);
    }

    public function pay(Request $request, $id)
    {
        $log = SaleWorkLog::with('sale')->findOrFail($id);

        if ($log->status !== 'completed') {
            return back()->with('error', 'Only completed jobs can be paid.');
        }

        if ($log->isPaid()) {
            return back()->with('error', 'This job is already paid.');
        }

        $amount = (float) $log->price;
        if ($amount <= 0) {
            return back()->with('error', 'This job has no payable amount.');
        }

        if (!$log->user_id) {
            return back()->with('error', 'This job has no assigned worker.');
        }

        $billNo = $log->sale?->bill_no ?? ('#'.$log->sale_id);
        $detail = sprintf(
            'Worker payment — %s — %s',
            ucfirst((string) $log->stage),
            $billNo
        );

        DB::transaction(function () use ($log, $amount, $detail) {
            $ledger = Ledger::create([
                'customer_id' => $log->user_id,
                'customer_type' => 'user',
                'transaction_type' => 'credit',
                'sale_id' => $log->sale_id,
                'amount' => $amount,
                'detail' => $detail,
            ]);

            Cash::create([
                'type' => 'cash_payment',
                'amount' => $amount,
                'cash_date' => now()->toDateString(),
                'description' => $detail,
                'created_by' => auth()->id(),
            ]);

            $log->update([
                'paid_at' => now(),
                'ledger_id' => $ledger->id,
            ]);
        });

        return back()->with('success', 'Payment recorded in ledger for '.$billNo.'.');
    }

    private function buildReport(Request $request, bool $requireFilters = false): array
    {
        $workerTypes = [
            User::TYPE_CUTTER,
            User::TYPE_STITCHER,
            User::TYPE_CHECKER,
            User::TYPE_ALL_WORKER,
        ];

        $required = $requireFilters ? 'required' : 'required_with:from_date,to_date';
        $validated = $request->validate([
            'user_id' => [
                $required,
                'integer',
                Rule::exists('users', 'id')->whereIn('user_type', $workerTypes),
            ],
            'from_date' => [$requireFilters ? 'required' : 'required_with:user_id,to_date', 'nullable', 'date'],
            'to_date' => [$requireFilters ? 'required' : 'required_with:user_id,from_date', 'nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $users = User::whereIn('user_type', $workerTypes)->orderBy('name')->get();
        $selectedUser = isset($validated['user_id'])
            ? $users->firstWhere('id', (int) $validated['user_id'])
            : null;
        $entries = collect();
        $totalPrice = 0.0;
        $totalPaid = 0.0;
        $totalDue = 0.0;
        $rangeLabel = null;

        if ($selectedUser && !empty($validated['from_date']) && !empty($validated['to_date'])) {
            $entries = SaleWorkLog::with('sale')
                ->whereHas('sale')
                ->where('user_id', $selectedUser->id)
                ->where('status', 'completed')
                ->whereNotNull('completed_at')
                ->whereDate('completed_at', '>=', $validated['from_date'])
                ->whereDate('completed_at', '<=', $validated['to_date'])
                ->orderBy('completed_at')
                ->orderBy('id')
                ->get();

            $this->attachJobImages($entries);

            $totalPrice = (float) $entries->sum('price');
            $totalPaid = (float) $entries->whereNotNull('paid_at')->sum('price');
            $totalDue = $totalPrice - $totalPaid;
            $rangeLabel = \Carbon\Carbon::parse($validated['from_date'])->format('d M Y')
                . ' - '
                . \Carbon\Carbon::parse($validated['to_date'])->format('d M Y');
        }

        return [
            'users' => $users,
            'selectedUser' => $selectedUser,
            'fromDate' => $validated['from_date'] ?? '',
            'toDate' => $validated['to_date'] ?? '',
            'rangeLabel' => $rangeLabel,
            'entries' => $entries,
            'totalPrice' => $totalPrice,
            'totalPaid' => $totalPaid,
            'totalDue' => $totalDue,
            'hasReport' => $selectedUser !== null && $rangeLabel !== null,
        ];
    }

    private function attachJobImages($entries): void
    {
        $saleIds = $entries->pluck('sale_id')->filter()->unique()->values();
        if ($saleIds->isEmpty()) {
            return;
        }

        $workLogsBySale = SaleWorkLog::with('user')
            ->whereIn('sale_id', $saleIds)
            ->whereIn('status', ['completed', 'returned'])
            ->orderBy('id')
            ->get()
            ->groupBy('sale_id');

        $productIds = [];
        foreach ($entries as $entry) {
            $products = json_decode($entry->sale?->products ?? '[]', true) ?: [];
            foreach ($products as $product) {
                if (!empty($product['product_id'])) {
                    $productIds[] = (int) $product['product_id'];
                }
            }
        }

        $stocks = Stock::whereIn('id', array_unique($productIds))->get()->keyBy('id');

        foreach ($entries as $entry) {
            $entry->imageGroups = $this->buildImageGroups($entry->sale, $stocks, $workLogsBySale->get($entry->sale_id, collect()));
        }
    }

    private function buildImageGroups($sale, $stocks, $workLogs): array
    {
        $groups = [];

        $stockItems = [];
        $products = json_decode($sale?->products ?? '[]', true) ?: [];
        foreach ($products as $product) {
            $stock = $stocks->get((int) ($product['product_id'] ?? 0));
            if (!$stock) {
                continue;
            }
            foreach ($this->decodeImages($stock->images) as $image) {
                $stockItems[] = [
                    'src' => $this->imageUrl($image),
                    'caption' => trim(($stock->name ?? 'Stock').(!empty($product['sku']) ? ' · '.$product['sku'] : '')),
                ];
            }
        }
        $groups[] = ['label' => 'Stock', 'items' => $stockItems];

        $invoiceItems = [];
        foreach ($this->decodeImages($sale?->images) as $image) {
            $invoiceItems[] = [
                'src' => $this->imageUrl($image),
                'caption' => 'Invoice',
            ];
        }
        $groups[] = ['label' => 'Invoice', 'items' => $invoiceItems];

        foreach ($workLogs as $log) {
            $items = [];
            foreach ($log->images_list as $image) {
                $items[] = [
                    'src' => $this->imageUrl($image),
                    'caption' => ucfirst((string) $log->stage),
                ];
            }
            $status = $log->status === 'returned' ? ' returned' : '';
            $groups[] = [
                'label' => ucfirst((string) $log->stage).$status.' — '.($log->user->name ?? 'Worker'),
                'items' => $items,
            ];
        }

        return $groups;
    }

    private function decodeImages($value): array
    {
        if (empty($value)) {
            return [];
        }
        if (is_array($value)) {
            return array_values(array_filter($value));
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? array_values(array_filter($decoded)) : [];
    }

    private function imageUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }
}
