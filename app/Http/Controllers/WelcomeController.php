<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query
                ->where('is_active', true)
                ->whereIn('slug', ['heels', 'flats', 'sandals']))
            ->whereHas('variants')
            ->with([
                'category:id,name,slug',
                'variants' => fn ($query) => $query
                    ->select('id', 'product_id', 'color_id', 'size_id', 'retail_price')
                    ->orderBy('id'),
                'variants.color:id,name,hex_code',
                'variants.size:id,eu_size',
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): array {
                $variants = $product->variants;
                $representativeVariant = $variants->first();

                if (! $representativeVariant) {
                    throw new LogicException("Product {$product->id} has no variants.");
                }

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category->slug,
                    'price' => (int) $variants->min('retail_price'),
                    'sizes' => $variants
                        ->pluck('size.eu_size')
                        ->unique()
                        ->sort()
                        ->values()
                        ->map(fn (string $size): int => (int) $size)
                        ->all(),
                    'color' => $representativeVariant->color->name,
                    'shoeColor' => $representativeVariant->color->hex_code,
                ];
            });

        return Inertia::render('Welcome', [
            'products' => $products,
        ]);
    }
}
