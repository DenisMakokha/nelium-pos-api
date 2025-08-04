<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    /**
     * Create journal entry for a sale transaction
     */
    public function createSaleJournalEntry(Sale $sale): JournalEntry
    {
        return DB::transaction(function () use ($sale) {
            $journalEntry = JournalEntry::create([
                'entry_number' => JournalEntry::generateEntryNumber(),
                'user_id' => $sale->user_id,
                'entry_date' => $sale->sale_date->toDateString(),
                'reference' => 'sale_' . $sale->id,
                'description' => "Sale #{$sale->sale_number}",
                'total_amount' => $sale->total_amount,
                'is_auto_generated' => true,
            ]);

            // Get required accounts
            $cashAccount = Account::where('code', '1001')->first(); // Cash
            $salesAccount = Account::where('code', '4001')->first(); // Sales Revenue
            $taxPayableAccount = Account::where('code', '2001')->first(); // Tax Payable
            $inventoryAccount = Account::where('code', '1002')->first(); // Inventory
            $cogsAccount = Account::where('code', '5001')->first(); // Cost of Goods Sold

            // Debit Cash (Asset increases)
            JournalEntryLine::create([
                'journal_entry_id' => $journalEntry->id,
                'account_id' => $cashAccount->id,
                'debit_amount' => $sale->total_amount,
                'credit_amount' => 0,
                'description' => 'Cash received from sale',
            ]);

            // Credit Sales Revenue
            JournalEntryLine::create([
                'journal_entry_id' => $journalEntry->id,
                'account_id' => $salesAccount->id,
                'debit_amount' => 0,
                'credit_amount' => $sale->subtotal,
                'description' => 'Sales revenue',
            ]);

            // Credit Tax Payable (if applicable)
            if ($sale->tax_amount > 0) {
                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $taxPayableAccount->id,
                    'debit_amount' => 0,
                    'credit_amount' => $sale->tax_amount,
                    'description' => 'Tax collected',
                ]);
            }

            // Record COGS entries
            $totalCogs = 0;
            foreach ($sale->saleItems as $item) {
                $cogs = $item->quantity * $item->product->cost_price;
                $totalCogs += $cogs;
            }

            if ($totalCogs > 0) {
                // Debit COGS (Expense increases)
                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $cogsAccount->id,
                    'debit_amount' => $totalCogs,
                    'credit_amount' => 0,
                    'description' => 'Cost of goods sold',
                ]);

                // Credit Inventory (Asset decreases)
                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $inventoryAccount->id,
                    'debit_amount' => 0,
                    'credit_amount' => $totalCogs,
                    'description' => 'Inventory reduction',
                ]);
            }

            // Update account balances
            $this->updateAccountBalances($journalEntry);

            return $journalEntry;
        });
    }

    /**
     * Create manual journal entry
     */
    public function createManualJournalEntry(array $data): JournalEntry
    {
        return DB::transaction(function () use ($data) {
            $journalEntry = JournalEntry::create([
                'entry_number' => JournalEntry::generateEntryNumber(),
                'user_id' => $data['user_id'],
                'entry_date' => $data['entry_date'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'],
                'total_amount' => collect($data['lines'])->sum('debit_amount'),
                'is_auto_generated' => false,
            ]);

            foreach ($data['lines'] as $line) {
                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $line['account_id'],
                    'debit_amount' => $line['debit_amount'] ?? 0,
                    'credit_amount' => $line['credit_amount'] ?? 0,
                    'description' => $line['description'] ?? null,
                ]);
            }

            $this->updateAccountBalances($journalEntry);

            return $journalEntry;
        });
    }

    /**
     * Update account balances based on journal entry
     */
    private function updateAccountBalances(JournalEntry $journalEntry): void
    {
        foreach ($journalEntry->journalEntryLines as $line) {
            $account = $line->account;
            
            if ($line->debit_amount > 0) {
                $account->updateBalance($line->debit_amount, 'debit');
            }
            
            if ($line->credit_amount > 0) {
                $account->updateBalance($line->credit_amount, 'credit');
            }
        }
    }

    /**
     * Get trial balance
     */
    public function getTrialBalance(): array
    {
        $accounts = Account::active()
            ->orderBy('code')
            ->get()
            ->map(function ($account) {
                return [
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->type,
                    'debit_balance' => $account->current_balance >= 0 ? $account->current_balance : 0,
                    'credit_balance' => $account->current_balance < 0 ? abs($account->current_balance) : 0,
                ];
            });

        return [
            'accounts' => $accounts,
            'total_debits' => $accounts->sum('debit_balance'),
            'total_credits' => $accounts->sum('credit_balance'),
        ];
    }

    /**
     * Get profit and loss statement
     */
    public function getProfitLoss($startDate, $endDate): array
    {
        $revenue = Account::revenue()
            ->get()
            ->map(function ($account) use ($startDate, $endDate) {
                $balance = $this->getAccountBalanceForPeriod($account->id, $startDate, $endDate);
                return [
                    'name' => $account->name,
                    'amount' => $balance,
                ];
            });

        $expenses = Account::expenses()
            ->get()
            ->map(function ($account) use ($startDate, $endDate) {
                $balance = $this->getAccountBalanceForPeriod($account->id, $startDate, $endDate);
                return [
                    'name' => $account->name,
                    'amount' => $balance,
                ];
            });

        $totalRevenue = $revenue->sum('amount');
        $totalExpenses = $expenses->sum('amount');

        return [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $totalRevenue - $totalExpenses,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    /**
     * Get account balance for a specific period
     */
    private function getAccountBalanceForPeriod($accountId, $startDate, $endDate): float
    {
        $debits = JournalEntryLine::where('account_id', $accountId)
            ->whereHas('journalEntry', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('entry_date', [$startDate, $endDate]);
            })
            ->sum('debit_amount');

        $credits = JournalEntryLine::where('account_id', $accountId)
            ->whereHas('journalEntry', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('entry_date', [$startDate, $endDate]);
            })
            ->sum('credit_amount');

        return $credits - $debits; // For revenue/expense accounts
    }
}
