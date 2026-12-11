<?php

namespace App\Http\Controllers;

use App\Http\Requests\CaptureInventoryRequest;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'stock_status' => ['nullable', 'string', Rule::in(['all', 'in_stock', 'low_stock', 'out_of_stock'])],
            'variants_per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : null;
        $stockStatus = $validated['stock_status'] ?? 'all';
        $variantsPerPage = (int) ($validated['variants_per_page'] ?? 15);
        $variantColumns = [
            'id',
            'product_id',
            'color_id',
            'size_id',
            'sku',
            'barcode',
            'stock_quantity',
            'reorder_level',
        ];
        $variantRelations = [
            'product:id,name,category_id,subcategory_id',
            'product.category:id,name',
            'product.subcategory:id,name',
            'color:id,name,hex_code',
            'size:id,eu_size',
        ];

        $variantsQuery = ProductVariant::query()
            ->select($variantColumns)
            ->with($variantRelations);

        if ($search !== '') {
            $searchPattern = '%'.$search.'%';
            $variantsQuery->where(function (Builder $query) use ($searchPattern): void {
                $query->where('sku', 'like', $searchPattern)
                    ->orWhere('barcode', 'like', $searchPattern)
                    ->orWhereHas('product', fn (Builder $productQuery) => $productQuery->where('name', 'like', $searchPattern))
                    ->orWhereHas('product.category', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', $searchPattern))
                    ->orWhereHas('product.subcategory', fn (Builder $subcategoryQuery) => $subcategoryQuery->where('name', 'like', $searchPattern))
                    ->orWhereHas('color', fn (Builder $colorQuery) => $colorQuery->where('name', 'like', $searchPattern))
                    ->orWhereHas('size', fn (Builder $sizeQuery) => $sizeQuery->where('eu_size', 'like', $searchPattern));
            });
        }

        if ($categoryId !== null) {
            $variantsQuery->whereHas('product', fn (Builder $query) => $query->where('category_id', $categoryId));
        }

        if ($stockStatus === 'in_stock') {
            $variantsQuery->where('stock_quantity', '>', 0);
        } elseif ($stockStatus === 'low_stock') {
            $variantsQuery->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'reorder_level');
        } elseif ($stockStatus === 'out_of_stock') {
            $variantsQuery->where('stock_quantity', 0);
        }

        $summary = ProductVariant::query()
            ->selectRaw('COUNT(*) as tracked_variants')
            ->selectRaw('COALESCE(SUM(stock_quantity), 0) as pairs_on_hand')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_quantity > 0 AND stock_quantity <= reorder_level THEN 1 ELSE 0 END), 0) as low_stock_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->firstOrFail();

        return Inertia::render('Inventory/Index', [
            'variants' => $variantsQuery
                ->orderBy('sku')
                ->paginate($variantsPerPage, $variantColumns, 'variants_page')
                ->withQueryString(),
            'captureOptions' => ProductVariant::query()
                ->select($variantColumns)
                ->with($variantRelations)
                ->orderBy('sku')
                ->get(),
            'summary' => [
                'trackedVariants' => (int) $summary->tracked_variants,
                'pairsOnHand' => (int) $summary->pairs_on_hand,
                'lowStockCount' => (int) $summary->low_stock_count,
                'outOfStockCount' => (int) $summary->out_of_stock_count,
            ],
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'stock_status' => $stockStatus,
            ],
        ]);
    }

    public function movements(Request $request): Response
    {
        $validated = $request->validate([
            'movements_per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
        ]);
        $movementsPerPage = (int) ($validated['movements_per_page'] ?? 15);

        return Inertia::render('Inventory/Movements', [
            'movements' => InventoryMovement::query()
                ->select([
                    'id',
                    'product_variant_id',
                    'movement_type',
                    'quantity_change',
                    'notes',
                    'created_at',
                ])
                ->with(['productVariant:id,sku,product_id,color_id,size_id', 'productVariant.product:id,name'])
                ->latest()
                ->paginate($movementsPerPage, ['*'], 'movements_page')
                ->withQueryString(),
        ]);
    }

    public function store(CaptureInventoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request): void {
            $variant = ProductVariant::query()
                ->lockForUpdate()
                ->findOrFail($validated['product_variant_id']);
            $quantity = (int) $validated['quantity'];
            $variant->increment('stock_quantity', $quantity);

            InventoryMovement::query()->create([
                'product_variant_id' => $variant->id,
                'user_id' => $request->user()->id,
                'movement_type' => 'incoming',
                'quantity_change' => $quantity,
                'unit_cost' => $validated['unit_cost'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        }, attempts: 3);

        return back()->with('success', 'Inventory captured successfully.');
    }
}
