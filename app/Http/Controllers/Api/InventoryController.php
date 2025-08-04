<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    protected $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function stockMovements(Request $request)
    {
        $query = StockMovement::with(['product:id,name', 'user:id,name'])
            ->orderBy('movement_date', 'desc');

        // Product filter
        if ($request->has('product_id')) {
            $query->where('product_id', $request->get('product_id'));
        }

        // Movement type filter
        if ($request->has('type')) {
            $query->where('type', $request->get('type'));
        }

        // Date range filter
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('movement_date', [
                $request->get('start_date'),
                $request->get('end_date')
            ]);
        }

        $movements = $query->paginate($request->get('per_page', 50));

        return response()->json($movements);
    }

    public function adjustStock(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:in,out,adjustment',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $stockMovement = $this->inventoryService->recordStockMovement([
            'product_id' => $validated['product_id'],
            'user_id' => $request->user()->id,
            'type' => $validated['type'],
            'quantity' => $validated['quantity'],
            'unit_cost' => $validated['unit_cost'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'movement_date' => now(),
        ]);

        $stockMovement->load(['product:id,name', 'user:id,name']);

        return response()->json([
            'message' => 'Stock adjusted successfully',
            'stock_movement' => $stockMovement,
        ], 201);
    }

    public function bulkAdjustStock(Request $request)
    {
        $validated = $request->validate([
            'adjustments' => 'required|array|min:1',
            'adjustments.*.product_id' => 'required|exists:products,id',
            'adjustments.*.new_quantity' => 'required|integer|min:0',
            'adjustments.*.notes' => 'nullable|string',
        ]);

        $results = $this->inventoryService->bulkUpdateStock(
            $validated['adjustments'],
            $request->user()->id
        );

        $successCount = collect($results)->where('status', 'success')->count();
        $errorCount = collect($results)->where('status', 'error')->count();

        return response()->json([
            'message' => "Bulk adjustment completed: {$successCount} successful, {$errorCount} failed",
            'results' => $results,
        ]);
    }

    public function lowStock()
    {
        $products = $this->inventoryService->getLowStockProducts();

        return response()->json($products);
    }

    public function inventoryValuation()
    {
        $valuation = $this->inventoryService->getInventoryValuation();

        return response()->json($valuation);
    }

    public function stockMovementSummary(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $summary = $this->inventoryService->getStockMovementSummary(
            $request->start_date,
            $request->end_date
        );

        return response()->json($summary);
    }

    public function productStockHistory(Request $request, $productId)
    {
        $history = $this->inventoryService->getProductStockHistory(
            $productId,
            $request->get('limit', 50)
        );

        return response()->json($history);
    }
}
