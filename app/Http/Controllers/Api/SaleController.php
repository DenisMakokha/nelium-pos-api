<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\AccountingService;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    protected $accountingService;
    protected $inventoryService;

    public function __construct(AccountingService $accountingService, InventoryService $inventoryService)
    {
        $this->accountingService = $accountingService;
        $this->inventoryService = $inventoryService;
    }

    public function index(Request $request)
    {
        $query = Sale::with(['user:id,name', 'saleItems.product:id,name'])
            ->orderBy('sale_date', 'desc');

        // Date range filter
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('sale_date', [
                $request->get('start_date'),
                $request->get('end_date')
            ]);
        }

        // Cashier filter
        if ($request->has('cashier_id')) {
            $query->where('user_id', $request->get('cashier_id'));
        }

        // Today's sales
        if ($request->boolean('today')) {
            $query->today();
        }

        $sales = $query->paginate($request->get('per_page', 20));

        return response()->json($sales);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:cash,card,mobile_money,bank_transfer',
            'amount_paid' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Validate stock levels
        $stockErrors = $this->inventoryService->validateSaleItems($validated['items']);
        if (!empty($stockErrors)) {
            return response()->json([
                'message' => 'Insufficient stock for some items',
                'errors' => $stockErrors,
            ], 422);
        }

        return DB::transaction(function () use ($validated, $request) {
            // Calculate totals
            $subtotal = 0;
            $totalTax = 0;
            $totalDiscount = 0;

            foreach ($validated['items'] as $item) {
                $itemSubtotal = $item['quantity'] * $item['unit_price'];
                $itemDiscount = $item['discount_amount'] ?? 0;
                $itemTax = ($itemSubtotal - $itemDiscount) * 0.16; // Assuming 16% tax rate
                
                $subtotal += $itemSubtotal;
                $totalDiscount += $itemDiscount;
                $totalTax += $itemTax;
            }

            $totalAmount = $subtotal - $totalDiscount + $totalTax;
            $changeAmount = max(0, $validated['amount_paid'] - $totalAmount);

            // Create sale
            $sale = Sale::create([
                'sale_number' => Sale::generateSaleNumber(),
                'user_id' => $request->user()->id,
                'subtotal' => $subtotal,
                'tax_amount' => $totalTax,
                'discount_amount' => $totalDiscount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'amount_paid' => $validated['amount_paid'],
                'change_amount' => $changeAmount,
                'notes' => $validated['notes'],
                'sale_date' => now(),
            ]);

            // Create sale items
            foreach ($validated['items'] as $item) {
                $itemSubtotal = $item['quantity'] * $item['unit_price'];
                $itemDiscount = $item['discount_amount'] ?? 0;
                $itemTax = ($itemSubtotal - $itemDiscount) * 0.16;
                $itemTotal = $itemSubtotal - $itemDiscount + $itemTax;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_amount' => $itemDiscount,
                    'tax_amount' => $itemTax,
                    'total_amount' => $itemTotal,
                ]);
            }

            // Process inventory
            $this->inventoryService->processSaleItems($validated['items'], $request->user()->id);

            // Create accounting entries
            $this->accountingService->createSaleJournalEntry($sale);

            // Load relationships for response
            $sale->load(['saleItems.product:id,name', 'user:id,name']);

            return response()->json([
                'message' => 'Sale completed successfully',
                'sale' => $sale,
            ], 201);
        });
    }

    public function show(Sale $sale)
    {
        $sale->load(['saleItems.product', 'user:id,name']);
        
        return response()->json($sale);
    }

    public function todaysSales()
    {
        $sales = Sale::today()
            ->with(['user:id,name'])
            ->orderBy('sale_date', 'desc')
            ->get();

        $summary = [
            'total_sales' => $sales->count(),
            'total_amount' => $sales->sum('total_amount'),
            'cash_sales' => $sales->where('payment_method', 'cash')->sum('total_amount'),
            'card_sales' => $sales->where('payment_method', 'card')->sum('total_amount'),
            'mobile_money_sales' => $sales->where('payment_method', 'mobile_money')->sum('total_amount'),
        ];

        return response()->json([
            'sales' => $sales,
            'summary' => $summary,
        ]);
    }

    public function salesSummary(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $sales = Sale::whereBetween('sale_date', [
            $request->start_date,
            $request->end_date
        ])->get();

        $summary = [
            'period' => [
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
            ],
            'total_sales' => $sales->count(),
            'total_amount' => $sales->sum('total_amount'),
            'total_tax' => $sales->sum('tax_amount'),
            'total_discount' => $sales->sum('discount_amount'),
            'payment_methods' => [
                'cash' => $sales->where('payment_method', 'cash')->sum('total_amount'),
                'card' => $sales->where('payment_method', 'card')->sum('total_amount'),
                'mobile_money' => $sales->where('payment_method', 'mobile_money')->sum('total_amount'),
                'bank_transfer' => $sales->where('payment_method', 'bank_transfer')->sum('total_amount'),
            ],
            'daily_breakdown' => $sales->groupBy(function ($sale) {
                return $sale->sale_date->format('Y-m-d');
            })->map(function ($dailySales) {
                return [
                    'count' => $dailySales->count(),
                    'amount' => $dailySales->sum('total_amount'),
                ];
            }),
        ];

        return response()->json($summary);
    }
}
