<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\BillClaim;
use App\Models\User;
use App\Models\UserBank;
use App\Models\UserQris;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display the global administrative dashboard overview.
     */
    public function index(Request $request): View
    {
        // User statistics
        $totalUsers = User::count();
        $activeUsersCount = User::where('is_active', true)->count();
        $inactiveUsersCount = $totalUsers - $activeUsersCount;
        $newUsersCount30d = User::where('created_at', '>=', now()->subDays(30))->count();

        // Bill statistics & Financial aggregates
        $allBills = Bill::with(['user', 'items.claimItems.claim', 'claims.claimItems'])->get();
        $totalBills = $allBills->count();
        $settledBillsCount = $allBills->filter(fn (Bill $b) => $b->isFullySettled())->count();
        $activeBillsCount = $totalBills - $settledBillsCount;
        $totalTransactionAmount = (float) $allBills->sum('grand_total');
        $averageBillAmount = $totalBills > 0 ? (float) ($totalTransactionAmount / $totalBills) : 0.0;
        $settlementRate = $totalBills > 0 ? round(($settledBillsCount / $totalBills) * 100, 1) : 0.0;

        // Claims & Tip statistics
        $totalClaims = BillClaim::count();
        $confirmedClaimsCount = BillClaim::where('status', 'confirmed')->count();
        $pendingClaimsCount = BillClaim::where('status', 'pending')->count();
        $rejectedClaimsCount = BillClaim::where('status', 'rejected')->count();

        $confirmedClaims = BillClaim::where('status', 'confirmed')->get();
        $totalConfirmedAmount = (float) $confirmedClaims->sum(function (BillClaim $claim): float {
            return (float) ($claim->bill_amount > 0 ? $claim->bill_amount : $claim->amount);
        });
        $totalTips = (float) $confirmedClaims->sum(function (BillClaim $claim): float {
            return (float) ($claim->tip_amount > 0 ? $claim->tip_amount : $claim->surplus);
        });

        // Payment Method Adoptions
        $totalQrisCount = UserQris::count();
        $totalBankCount = UserBank::count();

        // Recent Data Feeds
        $recentClaims = BillClaim::with(['bill.user'])
            ->latest()
            ->take(10)
            ->get();

        // Filterable table of every bill + host leaderboard
        $statusOf = function (Bill $bill): string {
            if ($bill->isFullySettled()) {
                return 'settled';
            }

            return $bill->claims->where('status', 'pending')->isNotEmpty() ? 'pending' : 'ongoing';
        };

        $filters = [
            'user' => (int) $request->query('user', 0),
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($request->query('status'), ['settled', 'pending', 'ongoing'], true) ? $request->query('status') : '',
            'from' => $this->parseDate($request->query('from')),
            'to' => $this->parseDate($request->query('to')),
            'min' => is_numeric($request->query('min')) ? (float) $request->query('min') : null,
            'max' => is_numeric($request->query('max')) ? (float) $request->query('max') : null,
            'sort' => in_array($request->query('sort'), ['newest', 'oldest', 'amount_desc', 'amount_asc'], true) ? $request->query('sort') : 'newest',
        ];

        $filteredBills = $allBills
            ->filter(fn (Bill $b) => $filters['user'] === 0 || $b->user_id === $filters['user'])
            ->filter(fn (Bill $b) => $filters['q'] === '' || mb_stripos($b->title.' '.$b->slug, $filters['q']) !== false)
            ->filter(fn (Bill $b) => $filters['status'] === '' || $statusOf($b) === $filters['status'])
            ->filter(fn (Bill $b) => $filters['from'] === null || $b->created_at->greaterThanOrEqualTo($filters['from']->copy()->startOfDay()))
            ->filter(fn (Bill $b) => $filters['to'] === null || $b->created_at->lessThanOrEqualTo($filters['to']->copy()->endOfDay()))
            ->filter(fn (Bill $b) => $filters['min'] === null || $b->grand_total >= $filters['min'])
            ->filter(fn (Bill $b) => $filters['max'] === null || $b->grand_total <= $filters['max']);

        $filteredBills = match ($filters['sort']) {
            'oldest' => $filteredBills->sortBy('created_at'),
            'amount_desc' => $filteredBills->sortByDesc(fn (Bill $b) => $b->grand_total),
            'amount_asc' => $filteredBills->sortBy(fn (Bill $b) => $b->grand_total),
            default => $filteredBills->sortByDesc('created_at'),
        };

        $filteredTotal = (float) $filteredBills->sum(fn (Bill $b) => $b->grand_total);
        $filteredCount = $filteredBills->count();

        $perPage = 15;
        $page = max(1, (int) $request->query('page', 1));
        $bills = new LengthAwarePaginator(
            $filteredBills->forPage($page, $perPage)->values(),
            $filteredCount,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
        $billStatuses = $bills->getCollection()->mapWithKeys(fn (Bill $b) => [$b->id => $statusOf($b)]);

        $topSort = in_array($request->query('top'), ['amount', 'count', 'collected'], true) ? $request->query('top') : 'amount';
        $topUsers = $allBills->groupBy('user_id')->map(function ($userBills) use ($statusOf) {
            return (object) [
                'user' => $userBills->first()->user,
                'bills_count' => $userBills->count(),
                'settled_count' => $userBills->filter(fn (Bill $b) => $statusOf($b) === 'settled')->count(),
                'total_fronted' => (float) $userBills->sum(fn (Bill $b) => $b->grand_total),
                'total_collected' => (float) $userBills->sum(fn (Bill $b) => $b->total_confirmed_paid),
                'last_bill_at' => $userBills->max('created_at'),
            ];
        })->filter(fn ($row) => $row->user !== null)
            ->sortByDesc(fn ($row) => match ($topSort) {
                'count' => $row->bills_count,
                'collected' => $row->total_collected,
                default => $row->total_fronted,
            })
            ->take(10)
            ->values();

        $hostOptions = User::whereIn('id', $allBills->pluck('user_id')->unique())->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'activeUsersCount' => $activeUsersCount,
            'inactiveUsersCount' => $inactiveUsersCount,
            'newUsersCount30d' => $newUsersCount30d,
            'totalBills' => $totalBills,
            'settledBillsCount' => $settledBillsCount,
            'activeBillsCount' => $activeBillsCount,
            'totalTransactionAmount' => $totalTransactionAmount,
            'averageBillAmount' => $averageBillAmount,
            'settlementRate' => $settlementRate,
            'totalClaims' => $totalClaims,
            'confirmedClaimsCount' => $confirmedClaimsCount,
            'pendingClaimsCount' => $pendingClaimsCount,
            'rejectedClaimsCount' => $rejectedClaimsCount,
            'totalConfirmedAmount' => $totalConfirmedAmount,
            'totalTips' => $totalTips,
            'totalQrisCount' => $totalQrisCount,
            'totalBankCount' => $totalBankCount,
            'bills' => $bills,
            'billStatuses' => $billStatuses,
            'filters' => $filters,
            'filteredTotal' => $filteredTotal,
            'filteredCount' => $filteredCount,
            'topUsers' => $topUsers,
            'topSort' => $topSort,
            'hostOptions' => $hostOptions,
            'recentClaims' => $recentClaims,
        ]);
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
