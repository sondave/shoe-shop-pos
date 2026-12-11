<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'products_per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));
        $productsPerPage = (int) ($validated['products_per_page'] ?? 15);
        $variantColumns = [
            'id',
            'product_id',
            'color_id',
            'size_id',
            'sku',
            'barcode',
            'retail_price',
            'wholesale_price',
            'stock_quantity',
            'reorder_level',
        ];

        if (request()->user()->can('products.manage')) {
            $variantColumns[] = 'cost_price';
        }

        $productsQuery = Product::query()
            ->with([
                'category:id,name',
                'subcategory:id,name,category_id',
                'variants' => fn ($query) => $query->select($variantColumns),
                'variants.color:id,name,hex_code',
                'variants.size:id,eu_size,uk_size,us_size',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $searchPattern = '%'.$search.'%';
                $query->where(function (Builder $query) use ($searchPattern): void {
                    $query->where('name', 'like', $searchPattern)
                        ->orWhere('brand', 'like', $searchPattern)
                        ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', $searchPattern))
                        ->orWhereHas('subcategory', fn (Builder $subcategoryQuery) => $subcategoryQuery->where('name', 'like', $searchPattern));
                });
            });

        return Inertia::render('Products/Index', [
            'products' => $productsQuery
                ->orderBy('name')
                ->paginate($productsPerPage, ['*'], 'products_page')
                ->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'subcategories' => Subcategory::query()->orderBy('name')->get(['id', 'category_id', 'name']),
            'colors' => Color::query()->orderBy('name')->get(['id', 'name', 'hex_code']),
            'sizes' => Size::query()->orderBy('sort_order')->orderBy('eu_size')->get(['id', 'eu_size']),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $variantData = $validated['variants'];
        unset($validated['variants'], $validated['image']);
        $imagePath = $request->file('image')?->store('products', 'public');

        if ($request->hasFile('image') && ! $imagePath) {
            throw new RuntimeException('The product image could not be stored.');
        }

        try {
            DB::transaction(function () use ($validated, $variantData, $imagePath): void {
                $product = Product::query()->create([
                    ...$validated,
                    'image_path' => $imagePath,
                ]);

                foreach ($variantData as $variant) {
                    unset($variant['id']);
                    $product->variants()->create([
                        ...$variant,
                        'stock_quantity' => 0,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return back()->with('success', 'Product and variants created. Add stock from Inventory.');
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $variantData = $validated['variants'];
        unset($validated['variants'], $validated['image']);
        $oldImagePath = $product->image_path;
        $imagePath = $request->file('image')?->store('products', 'public');

        if ($request->hasFile('image') && ! $imagePath) {
            throw new RuntimeException('The product image could not be stored.');
        }

        try {
            DB::transaction(function () use ($product, $validated, $variantData, $imagePath): void {
                $product->update([
                    ...$validated,
                    ...($imagePath ? ['image_path' => $imagePath] : []),
                ]);

                foreach ($variantData as $variant) {
                    $variantId = $variant['id'] ?? null;
                    unset($variant['id']);

                    if ($variantId) {
                        $product->variants()->whereKey($variantId)->update($variant);
                    } else {
                        $product->variants()->create([
                            ...$variant,
                            'stock_quantity' => 0,
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        if ($imagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return back()->with('success', 'Product and variants updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $hasInventoryHistory = $product->variants()
            ->where(function ($query) {
                $query->where('stock_quantity', '>', 0)
                    ->orWhereHas('saleItems')
                    ->orWhereHas('inventoryMovements');
            })
            ->exists();

        if ($hasInventoryHistory) {
            throw ValidationException::withMessages([
                'product' => 'Products with stock or inventory history cannot be deleted. Deactivate the product instead.',
            ]);
        }

        $imagePath = $product->image_path;
        $product->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('success', 'Product deleted.');
    }
}
