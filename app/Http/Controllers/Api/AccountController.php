<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    /**
     * Display a listing of accounts
     */
    public function index(Request $request): JsonResponse
    {
        $query = Account::query();

        // Filter by type if provided
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by active status
        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $accounts = $query->orderBy('code')->get();

        return response()->json([
            'success' => true,
            'data' => $accounts
        ]);
    }

    /**
     * Store a newly created account
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:accounts,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'subtype' => 'required|in:current_asset,fixed_asset,current_liability,long_term_liability,equity,sales_revenue,other_revenue,cost_of_goods_sold,operating_expense,other_expense',
            'opening_balance' => 'nullable|numeric',
            'is_active' => 'boolean'
        ]);

        $validated['current_balance'] = $validated['opening_balance'] ?? 0;

        $account = Account::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully',
            'data' => $account
        ], 201);
    }

    /**
     * Display the specified account
     */
    public function show(Account $account): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $account
        ]);
    }

    /**
     * Update the specified account
     */
    public function update(Request $request, Account $account): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('accounts')->ignore($account->id)],
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'subtype' => 'required|in:current_asset,fixed_asset,current_liability,long_term_liability,equity,sales_revenue,other_revenue,cost_of_goods_sold,operating_expense,other_expense',
            'opening_balance' => 'nullable|numeric',
            'is_active' => 'boolean'
        ]);

        $account->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Account updated successfully',
            'data' => $account->fresh()
        ]);
    }

    /**
     * Remove the specified account
     */
    public function destroy(Account $account): JsonResponse
    {
        // Check if account has journal entry lines
        if ($account->journalEntryLines()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete account with existing journal entries'
            ], 422);
        }

        $account->delete();

        return response()->json([
            'success' => true,
            'message' => 'Account deleted successfully'
        ]);
    }

    /**
     * Toggle account active status
     */
    public function toggleActive(Account $account): JsonResponse
    {
        $account->update(['is_active' => !$account->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Account status updated successfully',
            'data' => $account->fresh()
        ]);
    }

    /**
     * Get accounts by type for dropdowns
     */
    public function byType(string $type): JsonResponse
    {
        $accounts = Account::active()
            ->where('type', $type)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'success' => true,
            'data' => $accounts
        ]);
    }
}
