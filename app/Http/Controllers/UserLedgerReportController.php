<?php

namespace App\Http\Controllers;

use App\Models\SaleWorkLog;
use App\Models\User;
use Illuminate\Http\Request;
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
        $rangeLabel = null;

        if ($selectedUser && !empty($validated['from_date']) && !empty($validated['to_date'])) {
            $entries = SaleWorkLog::with('sale')
                ->where('user_id', $selectedUser->id)
                ->where('status', 'completed')
                ->whereNotNull('completed_at')
                ->whereDate('completed_at', '>=', $validated['from_date'])
                ->whereDate('completed_at', '<=', $validated['to_date'])
                ->orderBy('completed_at')
                ->orderBy('id')
                ->get();

            $totalPrice = (float) $entries->sum('price');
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
            'hasReport' => $selectedUser !== null && $rangeLabel !== null,
        ];
    }
}
