<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleExchange;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function sales(Request $request): Response
    {
        ['filters' => $filters, 'range' => $dateRange] = $this->dateFilters($request);
        $salesBase = $this->completedSales($dateRange);

        return Inertia::render('Reports/Sales', [
            'filters' => $filters,
            'zReport' => $this->zReport($dateRange),
            'sales' => (clone $salesBase)
                ->with([
                    'user:id,name',
                    'items:id,sale_id,product_name,sku,color_name,eu_size,quantity,unit_price,line_total',
                    'payments:id,sale_id,method,amount,reference_code',
                ])
                ->latest('created_at')
                ->paginate(15, ['*'], 'sales_page')
                ->withQueryString(),
            'discounts' => $this->discountReport($dateRange),
            'exchanges' => SaleExchange::query()
                ->with([
                    'saleItem.sale:id,receipt_number',
                    'fromVariant.product:id,name',
                    'fromVariant.color:id,name,hex_code',
                    'fromVariant.size:id,eu_size',
                    'toVariant.product:id,name',
                    'toVariant.color:id,name,hex_code',
                    'toVariant.size:id,eu_size',
                    'user:id,name',
                ])
                ->whereBetween('created_at', $dateRange)
                ->latest('created_at')
                ->paginate(15, ['*'], 'exchanges_page')
                ->withQueryString(),
        ]);
    }

    public function inventory(Request $request): Response
    {
        $validated = $request->validate([
            'variants_per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
            'movements_per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
        ]);
        ['filters' => $filters, 'range' => $dateRange] = $this->dateFilters($request);
        $canViewCosts = $request->user()->can('reports.profit');
        $variantsPerPage = (int) ($validated['variants_per_page'] ?? 15);
        $movementsPerPage = (int) ($validated['movements_per_page'] ?? 15);
        $movementColumns = [
            'id',
            'product_variant_id',
            'user_id',
            'sale_id',
            'movement_type',
            'quantity_change',
            'notes',
            'created_at',
        ];

        if ($canViewCosts) {
            $movementColumns[] = 'unit_cost';
        }

        return Inertia::render('Reports/Inventory', [
            'filters' => $filters,
            'inventory' => $this->inventoryReport($canViewCosts, $variantsPerPage),
            'movements' => InventoryMovement::query()
                ->select($movementColumns)
                ->with([
                    'productVariant:id,product_id,color_id,size_id,sku,barcode',
                    'productVariant.product:id,name,category_id,subcategory_id',
                    'productVariant.product.category:id,name',
                    'productVariant.product.subcategory:id,name',
                    'productVariant.color:id,name,hex_code',
                    'productVariant.size:id,eu_size',
                    'user:id,name',
                    'sale:id,receipt_number',
                ])
                ->whereBetween('created_at', $dateRange)
                ->latest('created_at')
                ->paginate($movementsPerPage, ['*'], 'movements_page')
                ->withQueryString(),
        ]);
    }

    public function performance(Request $request): Response
    {
        ['filters' => $filters, 'range' => $dateRange] = $this->dateFilters($request);

        return Inertia::render('Reports/Performance', [
            'filters' => $filters,
            'performance' => $this->performanceReport($dateRange),
        ]);
    }

    /**
     * @return array{filters: array{from: string, to: string}, range: array{0: Carbon, 1: Carbon}}
     */
    private function dateFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $fromValue = $validated['from'] ?? now()->subDays(6)->toDateString();
        $toValue = $validated['to'] ?? now()->toDateString();

        if ($toValue < $fromValue) {
            throw ValidationException::withMessages([
                'to' => 'The end date must be on or after the start date.',
            ]);
        }

        $from = Carbon::parse($fromValue)->startOfDay();
        $to = Carbon::parse($toValue)->endOfDay();

        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages([
                'to' => 'Choose a date range of 367 days or fewer.',
            ]);
        }

        return [
            'filters' => ['from' => $fromValue, 'to' => $toValue],
            'range' => [$from, $to],
        ];
    }

    /**
     * @param  array{0: Carbon, 1: Carbon}  $dateRange
     * @return EloquentBuilder<Sale>
     */
    private function completedSales(array $dateRange): EloquentBuilder
    {
        return Sale::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', $dateRange);
    }

    /**
     * @param  array{0: Carbon, 1: Carbon}  $dateRange
     * @return array{daily: array<int, array<string, mixed>>, cashiers: array<int, array<string, mixed>>}
     */
    private function zReport(array $dateRange): array
    {
        $dailySales = DB::table('sales')
            ->where('status', 'completed')
            ->whereBetween('created_at', $dateRange)
            ->selectRaw(
                'DATE(created_at) as day, COUNT(*) as transactions, SUM(subtotal) as gross_sales, '.
                'SUM(discount) as discounts, SUM(subtotal - discount) as net_sales, SUM(tax) as vat, SUM(total) as total',
            )
            ->groupByRaw('DATE(created_at)')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $dailyPairs = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->selectRaw('DATE(sales.created_at) as day, SUM(sale_items.quantity) as pairs_sold')
            ->groupByRaw('DATE(sales.created_at)')
            ->get()
            ->keyBy('day');

        $dailyPayments = DB::table('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->selectRaw(
                'DATE(sales.created_at) as day, '.
                "SUM(CASE WHEN sale_payments.method = 'cash' THEN sale_payments.amount ELSE 0 END) as cash, ".
                "SUM(CASE WHEN sale_payments.method = 'mpesa' THEN sale_payments.amount ELSE 0 END) as mpesa",
            )
            ->groupByRaw('DATE(sales.created_at)')
            ->get()
            ->keyBy('day');

        $daily = $dailySales->map(function (object $sale, string $day) use ($dailyPairs, $dailyPayments): array {
            $pairs = $dailyPairs->get($day);
            $payments = $dailyPayments->get($day);

            return [
                'day' => $day,
                'transactions' => (int) $sale->transactions,
                'gross_sales' => (float) $sale->gross_sales,
                'discounts' => (float) $sale->discounts,
                'net_sales' => (float) $sale->net_sales,
                'vat' => (float) $sale->vat,
                'total' => (float) $sale->total,
                'pairs_sold' => (int) ($pairs->pairs_sold ?? 0),
                'cash' => (float) ($payments->cash ?? 0),
                'mpesa' => (float) ($payments->mpesa ?? 0),
            ];
        })->values()->all();

        $cashierSales = DB::table('sales')
            ->join('users', 'users.id', '=', 'sales.user_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->selectRaw(
                'DATE(sales.created_at) as day, sales.user_id, users.name as cashier, COUNT(*) as transactions, '.
                'SUM(sales.subtotal) as gross_sales, SUM(sales.discount) as discounts, '.
                'SUM(sales.subtotal - sales.discount) as net_sales, SUM(sales.tax) as vat, SUM(sales.total) as total',
            )
            ->groupByRaw('DATE(sales.created_at), sales.user_id, users.name')
            ->get();

        $cashierSummaries = [];
        foreach ($cashierSales as $sale) {
            $key = $sale->day.'|'.$sale->user_id;
            $cashierSummaries[$key] = [
                'day' => $sale->day,
                'cashier' => $sale->cashier,
                'transactions' => (int) $sale->transactions,
                'gross_sales' => (float) $sale->gross_sales,
                'discounts' => (float) $sale->discounts,
                'net_sales' => (float) $sale->net_sales,
                'vat' => (float) $sale->vat,
                'total' => (float) $sale->total,
                'pairs_sold' => 0,
                'cash' => 0.0,
                'mpesa' => 0.0,
            ];
        }

        $cashierPairs = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->selectRaw('DATE(sales.created_at) as day, sales.user_id, SUM(sale_items.quantity) as pairs_sold')
            ->groupByRaw('DATE(sales.created_at), sales.user_id')
            ->get();

        foreach ($cashierPairs as $pairs) {
            $key = $pairs->day.'|'.$pairs->user_id;
            $cashierSummaries[$key]['pairs_sold'] = (int) $pairs->pairs_sold;
        }

        $cashierPayments = DB::table('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->selectRaw(
                'DATE(sales.created_at) as day, sales.user_id, '.
                "SUM(CASE WHEN sale_payments.method = 'cash' THEN sale_payments.amount ELSE 0 END) as cash, ".
                "SUM(CASE WHEN sale_payments.method = 'mpesa' THEN sale_payments.amount ELSE 0 END) as mpesa",
            )
            ->groupByRaw('DATE(sales.created_at), sales.user_id')
            ->get();

        foreach ($cashierPayments as $payments) {
            $key = $payments->day.'|'.$payments->user_id;
            $cashierSummaries[$key]['cash'] = (float) $payments->cash;
            $cashierSummaries[$key]['mpesa'] = (float) $payments->mpesa;
        }

        return [
            'daily' => $daily,
            'cashiers' => array_values($cashierSummaries),
        ];
    }

    /**
     * @param  array{0: Carbon, 1: Carbon}  $dateRange
     */
    private function discountReport(array $dateRange): LengthAwarePaginator
    {
        $discounts = $this->completedSales($dateRange)
            ->where('discount', '>', 0)
            ->with([
                'user:id,name',
                'items:id,sale_id,product_name,sku,color_name,eu_size,quantity,unit_price,line_total',
                'items.exchanges.fromVariant:id,sku,color_id,size_id',
                'items.exchanges.fromVariant.color:id,name',
                'items.exchanges.fromVariant.size:id,eu_size',
            ])
            ->latest('created_at')
            ->paginate(15, ['*'], 'discounts_page')
            ->withQueryString();

        return $discounts->through(fn (Sale $sale): array => [
            'id' => $sale->id,
            'receipt_number' => $sale->receipt_number,
            'discount' => $sale->discount,
            'discount_reason' => $sale->discount_reason,
            'created_at' => $sale->created_at,
            'cashier' => $sale->user?->name,
            'items' => $this->allocateDiscount($sale),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function allocateDiscount(Sale $sale): array
    {
        $subtotalCents = (int) round((float) $sale->subtotal * 100);
        $discountCents = (int) round((float) $sale->discount * 100);
        $allocatedCents = 0;
        $items = $sale->items->values();

        return $items->map(function ($item, int $index) use ($items, $subtotalCents, $discountCents, &$allocatedCents): array {
            $lineCents = (int) round((float) $item->line_total * 100);
            $lineDiscountCents = $index === $items->count() - 1 || $subtotalCents === 0
                ? $discountCents - $allocatedCents
                : intdiv($discountCents * $lineCents, $subtotalCents);
            $allocatedCents += $lineDiscountCents;
            $originalVariant = $item->exchanges->sortBy('id')->first()?->fromVariant;

            return [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'sku' => $originalVariant?->sku ?? $item->sku,
                'color_name' => $originalVariant?->color?->name ?? $item->color_name,
                'eu_size' => $originalVariant?->size?->eu_size ?? $item->eu_size,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'original_price' => $this->money($lineCents),
                'discount_amount' => $this->money($lineDiscountCents),
                'final_price' => $this->money($lineCents - $lineDiscountCents),
            ];
        })->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function inventoryReport(bool $includeCost, int $perPage): array
    {
        $variantColumns = [
            'id',
            'product_id',
            'color_id',
            'size_id',
            'sku',
            'barcode',
            'retail_price',
            'stock_quantity',
            'reorder_level',
        ];

        if ($includeCost) {
            $variantColumns[] = 'cost_price';
        }

        $variants = ProductVariant::query()
            ->select($variantColumns)
            ->with([
                'product:id,name,category_id,subcategory_id',
                'product.category:id,name',
                'product.subcategory:id,name',
                'color:id,name,hex_code',
                'size:id,eu_size',
            ])
            ->orderBy('sku')
            ->paginate($perPage, $variantColumns, 'variants_page')
            ->withQueryString()
            ->through(function (ProductVariant $variant) use ($includeCost): array {
                $row = [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'barcode' => $variant->barcode,
                    'product' => $variant->product->name,
                    'category' => $variant->product->category->name,
                    'subcategory' => $variant->product->subcategory?->name,
                    'color' => $variant->color->name,
                    'hex_code' => $variant->color->hex_code,
                    'eu_size' => $variant->size->eu_size,
                    'stock_quantity' => $variant->stock_quantity,
                    'reorder_level' => $variant->reorder_level,
                    'retail_price' => (float) $variant->retail_price,
                    'retail_value' => round($variant->stock_quantity * (float) $variant->retail_price, 2),
                    'status' => $variant->stock_quantity === 0
                        ? 'out_of_stock'
                        : ($variant->stock_quantity <= $variant->reorder_level ? 'low_stock' : 'in_stock'),
                ];

                if ($includeCost) {
                    $row['cost_price'] = (float) $variant->cost_price;
                    $row['cost_value'] = round($variant->stock_quantity * (float) $variant->cost_price, 2);
                }

                return $row;
            });

        $totalsQuery = DB::table('product_variants')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= reorder_level THEN 1 ELSE 0 END), 0) as low_stock_count',
            )
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->selectRaw('COALESCE(SUM(stock_quantity * retail_price), 0) as retail_value');

        if ($includeCost) {
            $totalsQuery->addSelect(DB::raw('COALESCE(SUM(stock_quantity * cost_price), 0) as cost_value'));
        }

        $totals = $totalsQuery->first();

        $totalValues = ['retail_value' => (float) $totals->retail_value];

        if ($includeCost) {
            $totalValues['cost_value'] = (float) $totals->cost_value;
        }

        return [
            'variants' => $variants,
            'low_stock_count' => (int) $totals->low_stock_count,
            'out_of_stock_count' => (int) $totals->out_of_stock_count,
            'totals' => $totalValues,
        ];
    }

    /**
     * @param  array{0: Carbon, 1: Carbon}  $dateRange
     * @return array<string, mixed>
     */
    private function performanceReport(array $dateRange): array
    {
        $lines = $this->salesLines($dateRange);

        $categories = DB::query()
            ->fromSub(clone $lines, 'report_lines')
            ->select('category_id', 'category_name', 'subcategory_id', 'subcategory_name')
            ->selectRaw(
                'SUM(quantity) as pairs_sold, SUM(line_gross) as gross_revenue, '.
                'SUM(line_gross - item_discount) as net_revenue, '.
                'SUM(quantity * effective_unit_cost) as cost_of_goods_sold, '.
                'SUM(line_gross - item_discount - quantity * effective_unit_cost) as gross_profit, '.
                'CASE WHEN SUM(line_gross - item_discount) = 0 THEN 0 ELSE '.
                'SUM(line_gross - item_discount - quantity * effective_unit_cost) * 100.0 / '.
                'SUM(line_gross - item_discount) END as margin_percent',
            )
            ->groupBy('category_id', 'category_name', 'subcategory_id', 'subcategory_name')
            ->orderByDesc('net_revenue')
            ->get();

        $variantPerformance = DB::query()
            ->fromSub(clone $lines, 'report_lines')
            ->select(
                'variant_id',
                'product_name',
                'color_name',
                'sku',
                'barcode',
                'size_id',
                'eu_size',
            )
            ->selectRaw(
                'SUM(quantity) as pairs_sold, SUM(line_gross) as gross_revenue, '.
                'SUM(line_gross - item_discount) as net_revenue, '.
                'SUM(quantity * effective_unit_cost) as cost_of_goods_sold, '.
                'SUM(line_gross - item_discount - quantity * effective_unit_cost) as gross_profit, '.
                'CASE WHEN SUM(line_gross - item_discount) = 0 THEN 0 ELSE '.
                'SUM(line_gross - item_discount - quantity * effective_unit_cost) * 100.0 / '.
                'SUM(line_gross - item_discount) END as margin_percent',
            )
            ->groupBy('variant_id', 'product_name', 'color_name', 'sku', 'barcode', 'size_id', 'eu_size');

        $topVariants = (clone $variantPerformance)
            ->orderByDesc('pairs_sold')
            ->orderBy('product_name')
            ->limit(10)
            ->get();

        $topSizes = DB::query()
            ->fromSub(clone $lines, 'report_lines')
            ->select('size_id', 'eu_size')
            ->selectRaw(
                'SUM(quantity) as pairs_sold, SUM(line_gross - item_discount) as net_revenue',
            )
            ->groupBy('size_id', 'eu_size')
            ->orderByDesc('pairs_sold')
            ->get();

        return [
            'categories' => $categories,
            'top_variants' => $topVariants,
            'top_sizes' => $topSizes,
            'profitability' => (clone $variantPerformance)
                ->orderByDesc('gross_profit')
                ->paginate(15, ['*'], 'profitability_page')
                ->withQueryString(),
        ];
    }

    /**
     * @param  array{0: Carbon, 1: Carbon}  $dateRange
     */
    private function salesLines(array $dateRange): QueryBuilder
    {
        $firstExchanges = DB::table('sale_exchanges')
            ->selectRaw('sale_item_id, MIN(id) as first_exchange_id')
            ->groupBy('sale_item_id');

        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoinSub($firstExchanges, 'first_exchanges', 'first_exchanges.sale_item_id', '=', 'sale_items.id')
            ->leftJoin('sale_exchanges as first_exchange', 'first_exchange.id', '=', 'first_exchanges.first_exchange_id')
            ->join('product_variants as sold_variant', function (JoinClause $join): void {
                $join->on(
                    'sold_variant.id',
                    '=',
                    DB::raw('COALESCE(first_exchange.from_variant_id, sale_items.product_variant_id)'),
                );
            })
            ->join('products', 'products.id', '=', 'sold_variant.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('subcategories', 'subcategories.id', '=', 'products.subcategory_id')
            ->join('colors', 'colors.id', '=', 'sold_variant.color_id')
            ->join('sizes', 'sizes.id', '=', 'sold_variant.size_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->select([
                'categories.id as category_id',
                'categories.name as category_name',
                'products.subcategory_id',
                'subcategories.name as subcategory_name',
                'sold_variant.id as variant_id',
                'products.name as product_name',
                'colors.name as color_name',
                'sold_variant.sku',
                'sold_variant.barcode',
                'sizes.id as size_id',
                'sizes.eu_size',
                'sale_items.quantity',
                'sale_items.line_total as line_gross',
                DB::raw('COALESCE(sale_items.unit_cost, sold_variant.cost_price) as effective_unit_cost'),
                DB::raw(
                    'ROUND(sale_items.line_total * sales.discount / NULLIF(sales.subtotal, 0), 2) as item_discount',
                ),
            ]);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
