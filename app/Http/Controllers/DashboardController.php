<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        ['filters' => $filters, 'range' => $dateRange] = $this->dateFilters($request);
        [$from, $to] = $dateRange;
        $dates = collect(range(0, (int) $from->diffInDays($to)))
            ->map(fn (int $daysFromStart): Carbon => $from->copy()->addDays($daysFromStart));

        $daily = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', $dateRange)
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');
        $dailyLabels = $dates->map(fn (Carbon $date): string => $date->format('M j'));
        $dailyValues = $dates->map(fn (Carbon $date): float => (float) ($daily->get($date->toDateString())?->revenue ?? 0));
        $payments = DB::table('sale_payments')
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->select('sale_payments.method', DB::raw('SUM(sale_payments.amount) as amount'))
            ->groupBy('sale_payments.method')
            ->get()
            ->keyBy('method');
        $categorySales = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('product_variants', 'product_variants.id', '=', 'sale_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', $dateRange)
            ->select('categories.name', DB::raw('SUM(sale_items.quantity) as quantity'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('quantity')
            ->get();
        $categoryStock = DB::table('product_variants')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->select('categories.name', DB::raw('SUM(product_variants.stock_quantity) as quantity'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('quantity')
            ->get();

        $periodSales = Sale::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', $dateRange);
        $stats = [
            'periodRevenue' => (float) (clone $periodSales)->sum('total'),
            'periodOrders' => (clone $periodSales)->count(),
            'periodPairs' => DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.status', 'completed')
                ->whereBetween('sales.created_at', $dateRange)
                ->sum('sale_items.quantity'),
            'lowStockVariants' => ProductVariant::query()->whereColumn('stock_quantity', '<=', 'reorder_level')->count(),
            'trackedVariants' => ProductVariant::query()->count(),
            'catalogStyles' => Product::query()->count(),
        ];

        if (request()->user()->can('reports.profit')) {
            $stats['inventoryValue'] = (float) ProductVariant::query()
                ->selectRaw('SUM(stock_quantity * cost_price) as value')
                ->value('value');
        }

        return Inertia::render('Dashboard', [
            'filters' => $filters,
            'stats' => $stats,
            'charts' => [
                'dailySales' => ['labels' => $dailyLabels, 'values' => $dailyValues],
                'payments' => [
                    'labels' => ['Cash', 'M-Pesa'],
                    'values' => [
                        (float) ($payments->get('cash')?->amount ?? 0),
                        (float) ($payments->get('mpesa')?->amount ?? 0),
                    ],
                ],
                'categories' => [
                    'labels' => $categorySales->pluck('name'),
                    'values' => $categorySales->pluck('quantity'),
                ],
                'stockByCategory' => [
                    'labels' => $categoryStock->pluck('name'),
                    'values' => $categoryStock->pluck('quantity'),
                ],
            ],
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

        $today = now();
        $fromValue = $validated['from'] ?? $today->copy()->subDays(6)->toDateString();
        $toValue = $validated['to'] ?? $today->toDateString();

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
}
