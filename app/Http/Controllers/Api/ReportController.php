<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountingService;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected $accountingService;
    protected $inventoryService;

    public function __construct(AccountingService $accountingService, InventoryService $inventoryService)
    {
        $this->accountingService = $accountingService;
        $this->inventoryService = $inventoryService;
    }

    public function trialBalance()
    {
        $trialBalance = $this->accountingService->getTrialBalance();

        return response()->json($trialBalance);
    }

    public function profitLoss(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $profitLoss = $this->accountingService->getProfitLoss(
            $request->start_date,
            $request->end_date
        );

        return response()->json($profitLoss);
    }

    public function inventoryReport()
    {
        $valuation = $this->inventoryService->getInventoryValuation();
        $lowStock = $this->inventoryService->getLowStockProducts();

        return response()->json([
            'valuation' => $valuation,
            'low_stock_items' => $lowStock,
            'total_products' => $valuation['items'] ? count($valuation['items']) : 0,
            'low_stock_count' => $lowStock->count(),
        ]);
    }

    public function salesReport(Request $request)
    {
        // This will be handled by SaleController::salesSummary
        // But we can add additional reporting logic here if needed
        return response()->json([
            'message' => 'Use /api/sales/summary endpoint for sales reports',
        ]);
    }
}
