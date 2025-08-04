<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    /**
     * Display a listing of journal entries
     */
    public function index(Request $request): JsonResponse
    {
        $query = JournalEntry::with(['lines.account', 'user'])
            ->orderBy('entry_date', 'desc')
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->has('start_date')) {
            $query->where('entry_date', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('entry_date', '<=', $request->end_date);
        }

        // Filter by reference
        if ($request->has('reference')) {
            $query->where('reference', 'like', "%{$request->reference}%");
        }

        $entries = $query->get();

        return response()->json([
            'success' => true,
            'data' => $entries
        ]);
    }

    /**
     * Store a newly created journal entry
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entry_date' => 'required|date',
            'reference' => 'required|string|max:255',
            'description' => 'required|string',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string'
        ]);

        // Validate that each line has either debit or credit (not both, not neither)
        foreach ($validated['lines'] as $index => $line) {
            $debit = floatval($line['debit'] ?? 0);
            $credit = floatval($line['credit'] ?? 0);
            
            if (($debit > 0 && $credit > 0) || ($debit == 0 && $credit == 0)) {
                return response()->json([
                    'success' => false,
                    'message' => "Line " . ($index + 1) . " must have either debit or credit amount, not both or neither"
                ], 422);
            }
        }

        // Calculate totals
        $totalDebits = collect($validated['lines'])->sum(fn($line) => floatval($line['debit'] ?? 0));
        $totalCredits = collect($validated['lines'])->sum(fn($line) => floatval($line['credit'] ?? 0));

        // Validate that debits equal credits
        if (abs($totalDebits - $totalCredits) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Total debits must equal total credits'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Generate entry number
            $lastEntry = JournalEntry::orderBy('id', 'desc')->first();
            $nextNumber = $lastEntry ? (intval(substr($lastEntry->entry_number, 3)) + 1) : 1;
            $entryNumber = 'JE-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

            // Create journal entry
            $journalEntry = JournalEntry::create([
                'entry_number' => $entryNumber,
                'user_id' => auth()->id() ?? 1, // Default to user 1 if no auth
                'entry_date' => $validated['entry_date'],
                'reference' => $validated['reference'],
                'description' => $validated['description'],
                'total_amount' => $totalDebits,
                'is_auto_generated' => false
            ]);

            // Create journal entry lines and update account balances
            foreach ($validated['lines'] as $lineData) {
                $debit = floatval($lineData['debit'] ?? 0);
                $credit = floatval($lineData['credit'] ?? 0);

                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $lineData['account_id'],
                    'debit_amount' => $debit,
                    'credit_amount' => $credit,
                    'description' => $lineData['description'] ?? null
                ]);

                // Update account balance
                $account = Account::find($lineData['account_id']);
                if ($account) {
                    // For normal balance accounts: Assets/Expenses increase with debits, decrease with credits
                    // Liabilities/Equity/Revenue increase with credits, decrease with debits
                    if (in_array($account->type, ['asset', 'expense'])) {
                        $account->current_balance += ($debit - $credit);
                    } else {
                        $account->current_balance += ($credit - $debit);
                    }
                    $account->save();
                }
            }

            DB::commit();

            // Load the created entry with relationships
            $journalEntry->load(['lines.account', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'Journal entry created successfully',
                'data' => $journalEntry
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error creating journal entry: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified journal entry
     */
    public function show(JournalEntry $journalEntry): JsonResponse
    {
        $journalEntry->load(['lines.account', 'user']);

        return response()->json([
            'success' => true,
            'data' => $journalEntry
        ]);
    }

    /**
     * Update the specified journal entry
     */
    public function update(Request $request, JournalEntry $journalEntry): JsonResponse
    {
        // Prevent updating auto-generated entries
        if ($journalEntry->is_auto_generated) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update auto-generated journal entries'
            ], 422);
        }

        $validated = $request->validate([
            'entry_date' => 'required|date',
            'reference' => 'required|string|max:255',
            'description' => 'required|string',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string'
        ]);

        // Same validation as store method
        foreach ($validated['lines'] as $index => $line) {
            $debit = floatval($line['debit'] ?? 0);
            $credit = floatval($line['credit'] ?? 0);
            
            if (($debit > 0 && $credit > 0) || ($debit == 0 && $credit == 0)) {
                return response()->json([
                    'success' => false,
                    'message' => "Line " . ($index + 1) . " must have either debit or credit amount, not both or neither"
                ], 422);
            }
        }

        $totalDebits = collect($validated['lines'])->sum(fn($line) => floatval($line['debit'] ?? 0));
        $totalCredits = collect($validated['lines'])->sum(fn($line) => floatval($line['credit'] ?? 0));

        if (abs($totalDebits - $totalCredits) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Total debits must equal total credits'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Reverse old account balance changes
            foreach ($journalEntry->lines as $oldLine) {
                $account = $oldLine->account;
                if ($account) {
                    if (in_array($account->type, ['asset', 'expense'])) {
                        $account->current_balance -= ($oldLine->debit_amount - $oldLine->credit_amount);
                    } else {
                        $account->current_balance -= ($oldLine->credit_amount - $oldLine->debit_amount);
                    }
                    $account->save();
                }
            }

            // Delete old lines
            $journalEntry->lines()->delete();

            // Update journal entry
            $journalEntry->update([
                'entry_date' => $validated['entry_date'],
                'reference' => $validated['reference'],
                'description' => $validated['description'],
                'total_amount' => $totalDebits
            ]);

            // Create new lines and update balances
            foreach ($validated['lines'] as $lineData) {
                $debit = floatval($lineData['debit'] ?? 0);
                $credit = floatval($lineData['credit'] ?? 0);

                JournalEntryLine::create([
                    'journal_entry_id' => $journalEntry->id,
                    'account_id' => $lineData['account_id'],
                    'debit_amount' => $debit,
                    'credit_amount' => $credit,
                    'description' => $lineData['description'] ?? null
                ]);

                // Update account balance
                $account = Account::find($lineData['account_id']);
                if ($account) {
                    if (in_array($account->type, ['asset', 'expense'])) {
                        $account->current_balance += ($debit - $credit);
                    } else {
                        $account->current_balance += ($credit - $debit);
                    }
                    $account->save();
                }
            }

            DB::commit();

            $journalEntry->load(['lines.account', 'user']);

            return response()->json([
                'success' => true,
                'message' => 'Journal entry updated successfully',
                'data' => $journalEntry
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error updating journal entry: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified journal entry
     */
    public function destroy(JournalEntry $journalEntry): JsonResponse
    {
        // Prevent deleting auto-generated entries
        if ($journalEntry->is_auto_generated) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete auto-generated journal entries'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Reverse account balance changes
            foreach ($journalEntry->lines as $line) {
                $account = $line->account;
                if ($account) {
                    if (in_array($account->type, ['asset', 'expense'])) {
                        $account->current_balance -= ($line->debit_amount - $line->credit_amount);
                    } else {
                        $account->current_balance -= ($line->credit_amount - $line->debit_amount);
                    }
                    $account->save();
                }
            }

            $journalEntry->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Journal entry deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error deleting journal entry: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get next available entry number
     */
    public function nextEntryNumber(): JsonResponse
    {
        $lastEntry = JournalEntry::orderBy('id', 'desc')->first();
        $nextNumber = $lastEntry ? (intval(substr($lastEntry->entry_number, 3)) + 1) : 1;
        $entryNumber = 'JE-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return response()->json([
            'success' => true,
            'data' => ['entry_number' => $entryNumber]
        ]);
    }
}
