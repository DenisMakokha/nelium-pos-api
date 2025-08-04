<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AccountingReportController extends Controller
{
    /**
     * Generate Trial Balance Report
     */
    public function trialBalance(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        $startDate = $request->start_date;
        $endDate = $request->end_date ?? now()->toDateString();

        // Get all accounts with their balances
        $accounts = Account::active()
            ->orderBy('code')
            ->get()
            ->map(function ($account) use ($startDate, $endDate) {
                // Calculate balance based on journal entries within date range
                $query = JournalEntryLine::where('account_id', $account->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                        if ($startDate) {
                            $q->where('entry_date', '>=', $startDate);
                        }
                        $q->where('entry_date', '<=', $endDate);
                    });

                $totalDebits = $query->sum('debit_amount');
                $totalCredits = $query->sum('credit_amount');

                // Calculate balance based on account type
                if (in_array($account->type, ['asset', 'expense'])) {
                    // Normal debit balance
                    $balance = $account->opening_balance + $totalDebits - $totalCredits;
                    $debit = $balance > 0 ? $balance : 0;
                    $credit = $balance < 0 ? abs($balance) : 0;
                } else {
                    // Normal credit balance (liability, equity, revenue)
                    $balance = $account->opening_balance + $totalCredits - $totalDebits;
                    $credit = $balance > 0 ? $balance : 0;
                    $debit = $balance < 0 ? abs($balance) : 0;
                }

                return [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->type,
                    'debit' => round($debit, 2),
                    'credit' => round($credit, 2)
                ];
            })
            ->filter(function ($account) {
                // Only include accounts with non-zero balances
                return $account['debit'] > 0 || $account['credit'] > 0;
            })
            ->values();

        $totalDebits = $accounts->sum('debit');
        $totalCredits = $accounts->sum('credit');
        $isBalanced = abs($totalDebits - $totalCredits) < 0.01;

        return response()->json([
            'success' => true,
            'data' => [
                'title' => 'Trial Balance',
                'subtitle' => $startDate 
                    ? "From {$startDate} to {$endDate}"
                    : "As of {$endDate}",
                'accounts' => $accounts,
                'totalDebits' => round($totalDebits, 2),
                'totalCredits' => round($totalCredits, 2),
                'isBalanced' => $isBalanced
            ]
        ]);
    }

    /**
     * Generate Profit & Loss Statement
     */
    public function profitLoss(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        $startDate = $request->start_date ?? now()->startOfYear()->toDateString();
        $endDate = $request->end_date ?? now()->toDateString();

        // Get revenue accounts
        $revenueAccounts = $this->getAccountBalances(['revenue'], $startDate, $endDate);
        $totalRevenue = $revenueAccounts->sum('balance');

        // Get expense accounts
        $expenseAccounts = $this->getAccountBalances(['expense'], $startDate, $endDate);
        $totalExpenses = $expenseAccounts->sum('balance');

        $netIncome = $totalRevenue - $totalExpenses;

        return response()->json([
            'success' => true,
            'data' => [
                'title' => 'Profit & Loss Statement',
                'subtitle' => "From {$startDate} to {$endDate}",
                'revenueAccounts' => $revenueAccounts,
                'totalRevenue' => round($totalRevenue, 2),
                'expenseAccounts' => $expenseAccounts,
                'totalExpenses' => round($totalExpenses, 2),
                'netIncome' => round($netIncome, 2),
                'isProfit' => $netIncome > 0
            ]
        ]);
    }

    /**
     * Generate Balance Sheet
     */
    public function balanceSheet(Request $request): JsonResponse
    {
        $request->validate([
            'as_of_date' => 'nullable|date'
        ]);

        $asOfDate = $request->as_of_date ?? now()->toDateString();

        // Get account balances as of the specified date
        $assetAccounts = $this->getAccountBalances(['asset'], null, $asOfDate);
        $totalAssets = $assetAccounts->sum('balance');

        $liabilityAccounts = $this->getAccountBalances(['liability'], null, $asOfDate);
        $totalLiabilities = $liabilityAccounts->sum('balance');

        $equityAccounts = $this->getAccountBalances(['equity'], null, $asOfDate);
        $totalEquity = $equityAccounts->sum('balance');

        // Calculate retained earnings (net income from all periods)
        $totalRevenue = Account::where('type', 'revenue')->sum('current_balance');
        $totalExpenses = Account::where('type', 'expense')->sum('current_balance');
        $retainedEarnings = $totalRevenue - $totalExpenses;

        $totalEquityWithRetained = $totalEquity + $retainedEarnings;
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquityWithRetained;

        $isBalanced = abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01;

        return response()->json([
            'success' => true,
            'data' => [
                'title' => 'Balance Sheet',
                'subtitle' => "As of {$asOfDate}",
                'assetAccounts' => $assetAccounts,
                'totalAssets' => round($totalAssets, 2),
                'liabilityAccounts' => $liabilityAccounts,
                'totalLiabilities' => round($totalLiabilities, 2),
                'equityAccounts' => $equityAccounts,
                'totalEquity' => round($totalEquity, 2),
                'retainedEarnings' => round($retainedEarnings, 2),
                'totalEquityWithRetained' => round($totalEquityWithRetained, 2),
                'totalLiabilitiesAndEquity' => round($totalLiabilitiesAndEquity, 2),
                'isBalanced' => $isBalanced
            ]
        ]);
    }

    /**
     * Get account balances for specific types within date range
     */
    private function getAccountBalances(array $types, ?string $startDate, string $endDate)
    {
        return Account::active()
            ->whereIn('type', $types)
            ->orderBy('code')
            ->get()
            ->map(function ($account) use ($startDate, $endDate) {
                // Calculate balance based on journal entries within date range
                $query = JournalEntryLine::where('account_id', $account->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                        if ($startDate) {
                            $q->where('entry_date', '>=', $startDate);
                        }
                        $q->where('entry_date', '<=', $endDate);
                    });

                $totalDebits = $query->sum('debit_amount');
                $totalCredits = $query->sum('credit_amount');

                // Calculate balance based on account type
                if (in_array($account->type, ['asset', 'expense'])) {
                    $balance = $account->opening_balance + $totalDebits - $totalCredits;
                } else {
                    $balance = $account->opening_balance + $totalCredits - $totalDebits;
                }

                return [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->type,
                    'balance' => round(abs($balance), 2) // Use absolute value for display
                ];
            })
            ->filter(function ($account) {
                return $account['balance'] > 0;
            })
            ->values();
    }

    /**
     * Get general ledger for a specific account
     */
    public function generalLedger(Request $request, Account $account): JsonResponse
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date'
        ]);

        $startDate = $request->start_date;
        $endDate = $request->end_date ?? now()->toDateString();

        $query = JournalEntryLine::where('account_id', $account->id)
            ->with(['journalEntry'])
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                if ($startDate) {
                    $q->where('entry_date', '>=', $startDate);
                }
                $q->where('entry_date', '<=', $endDate);
            })
            ->orderBy('created_at');

        $entries = $query->get()->map(function ($line) {
            return [
                'date' => $line->journalEntry->entry_date,
                'reference' => $line->journalEntry->reference,
                'description' => $line->description ?: $line->journalEntry->description,
                'debit' => $line->debit_amount,
                'credit' => $line->credit_amount,
                'entry_number' => $line->journalEntry->entry_number
            ];
        });

        // Calculate running balance
        $runningBalance = $account->opening_balance;
        $entries = $entries->map(function ($entry) use (&$runningBalance, $account) {
            if (in_array($account->type, ['asset', 'expense'])) {
                $runningBalance += ($entry['debit'] - $entry['credit']);
            } else {
                $runningBalance += ($entry['credit'] - $entry['debit']);
            }
            $entry['balance'] = round($runningBalance, 2);
            return $entry;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'account' => $account,
                'entries' => $entries,
                'opening_balance' => $account->opening_balance,
                'closing_balance' => round($runningBalance, 2)
            ]
        ]);
    }
}
