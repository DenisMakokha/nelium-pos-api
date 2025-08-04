<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Record stock movement and update product quantity
     */
    public function recordStockMovement(array $data): StockMovement
    {
        return DB::transaction(function () use ($data) {
            $product = Product::findOrFail($data['product_id']);
            $previousStock = $product->stock_quantity;
            
            // Calculate new stock based on movement type
            $newStock = match ($data['type']) {
                'in' => $previousStock + $data['quantity'],
                'out' => $previousStock - $data['quantity'],
                'adjustment' => $data['quantity'], // Direct set to quantity
                default => $previousStock
            };

            // Create stock movement record
            $stockMovement = StockMovement::create([
                'product_id' => $data['product_id'],
                'user_id' => $data['user_id'],
                'type' => $data['type'],
                'quantity' => $data['quantity'],
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'unit_cost' => $data['unit_cost'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'movement_date' => $data['movement_date'] ?? now(),
            ]);

            // Update product stock if tracking is enabled
            if ($product->track_stock) {
                $product->update(['stock_quantity' => $newStock]);
            }

            return $stockMovement;
        });
    }

    /**
     * Process sale items and reduce stock
     */
    public function processSaleItems(array $saleItems, int $userId): void
    {
        foreach ($saleItems as $item) {
            $this->recordStockMovement([
                'product_id' => $item['product_id'],
                'user_id' => $userId,
                'type' => 'out',
                'quantity' => $item['quantity'],
                'reference' => 'sale_' . ($item['sale_id'] ?? 'pending'),
                'notes' => 'Stock reduced due to sale',
                'movement_date' => now(),
            ]);
        }
    }

    /**
     * Get low stock products
     */
    public function getLowStockProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return Product::active()
            ->lowStock()
            ->with('category')
            ->orderBy('stock_quantity', 'asc')
            ->get();
    }

    /**
     * Get stock movement history for a product
     */
    public function getProductStockHistory(int $productId, int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return StockMovement::where('product_id', $productId)
            ->with(['user:id,name', 'product:id,name'])
            ->orderBy('movement_date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get inventory valuation
     */
    public function getInventoryValuation(): array
    {
        $products = Product::active()
            ->where('track_stock', true)
            ->get();

        $totalCostValue = 0;
        $totalRetailValue = 0;
        $items = [];

        foreach ($products as $product) {
            $costValue = $product->stock_quantity * $product->cost_price;
            $retailValue = $product->stock_quantity * $product->retail_price;
            
            $totalCostValue += $costValue;
            $totalRetailValue += $retailValue;

            $items[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'quantity' => $product->stock_quantity,
                'cost_price' => $product->cost_price,
                'retail_price' => $product->retail_price,
                'cost_value' => $costValue,
                'retail_value' => $retailValue,
            ];
        }

        return [
            'items' => $items,
            'total_cost_value' => $totalCostValue,
            'total_retail_value' => $totalRetailValue,
            'potential_profit' => $totalRetailValue - $totalCostValue,
        ];
    }

    /**
     * Get stock movement summary for a period
     */
    public function getStockMovementSummary($startDate, $endDate): array
    {
        $movements = StockMovement::whereBetween('movement_date', [$startDate, $endDate])
            ->with('product:id,name')
            ->get()
            ->groupBy('type');

        $summary = [
            'stock_in' => [
                'count' => $movements->get('in', collect())->count(),
                'total_quantity' => $movements->get('in', collect())->sum('quantity'),
                'total_value' => $movements->get('in', collect())->sum(function ($item) {
                    return $item->quantity * ($item->unit_cost ?? 0);
                }),
            ],
            'stock_out' => [
                'count' => $movements->get('out', collect())->count(),
                'total_quantity' => $movements->get('out', collect())->sum('quantity'),
            ],
            'adjustments' => [
                'count' => $movements->get('adjustment', collect())->count(),
                'total_quantity' => $movements->get('adjustment', collect())->sum('quantity'),
            ],
        ];

        return $summary;
    }

    /**
     * Bulk update stock levels
     */
    public function bulkUpdateStock(array $updates, int $userId): array
    {
        $results = [];

        DB::transaction(function () use ($updates, $userId, &$results) {
            foreach ($updates as $update) {
                try {
                    $stockMovement = $this->recordStockMovement([
                        'product_id' => $update['product_id'],
                        'user_id' => $userId,
                        'type' => 'adjustment',
                        'quantity' => $update['new_quantity'],
                        'notes' => $update['notes'] ?? 'Bulk stock update',
                        'movement_date' => now(),
                    ]);

                    $results[] = [
                        'product_id' => $update['product_id'],
                        'status' => 'success',
                        'stock_movement_id' => $stockMovement->id,
                    ];
                } catch (\Exception $e) {
                    $results[] = [
                        'product_id' => $update['product_id'],
                        'status' => 'error',
                        'message' => $e->getMessage(),
                    ];
                }
            }
        });

        return $results;
    }

    /**
     * Check if product has sufficient stock
     */
    public function hasSufficientStock(int $productId, int $requiredQuantity): bool
    {
        $product = Product::find($productId);
        
        if (!$product || !$product->track_stock) {
            return true; // Don't restrict if product doesn't exist or doesn't track stock
        }

        return $product->stock_quantity >= $requiredQuantity;
    }

    /**
     * Validate sale items against stock levels
     */
    public function validateSaleItems(array $saleItems): array
    {
        $errors = [];

        foreach ($saleItems as $item) {
            if (!$this->hasSufficientStock($item['product_id'], $item['quantity'])) {
                $product = Product::find($item['product_id']);
                $errors[] = [
                    'product_id' => $item['product_id'],
                    'product_name' => $product->name ?? 'Unknown',
                    'requested_quantity' => $item['quantity'],
                    'available_quantity' => $product->stock_quantity ?? 0,
                    'message' => 'Insufficient stock available',
                ];
            }
        }

        return $errors;
    }
}
