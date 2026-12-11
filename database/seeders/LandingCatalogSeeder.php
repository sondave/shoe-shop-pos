<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LandingCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $styles = [
            [
                'name' => 'Karura Stiletto Pump',
                'category' => 'Heels',
                'subcategory' => 'Pumps',
                'price' => 4200,
                'sizes' => [37, 38, 39, 40],
                'color' => ['name' => 'Deep Burgundy', 'hex_code' => '#78283D'],
            ],
            [
                'name' => 'Muthaiga Pointed Mule',
                'category' => 'Flats',
                'subcategory' => 'Loafers',
                'price' => 2900,
                'sizes' => [36, 37, 38, 39, 40, 41],
                'color' => ['name' => 'Warm Cognac', 'hex_code' => '#B97946'],
            ],
            [
                'name' => 'Watamu Strappy Sandal',
                'category' => 'Sandals',
                'subcategory' => 'Strappy Sandals',
                'price' => 2500,
                'sizes' => [36, 37, 38, 39],
                'color' => ['name' => 'Olive Sage', 'hex_code' => '#4F6B5D'],
            ],
            [
                'name' => 'Kilimani Block Heel',
                'category' => 'Heels',
                'subcategory' => 'Block Heels',
                'price' => 3800,
                'sizes' => [38, 39, 40, 41],
                'color' => ['name' => 'Espresso Ink', 'hex_code' => '#3D2B26'],
            ],
            [
                'name' => 'Karen Tassel Loafer',
                'category' => 'Flats',
                'subcategory' => 'Loafers',
                'price' => 3400,
                'sizes' => [37, 38, 39, 40],
                'color' => ['name' => 'Soft Oat', 'hex_code' => '#9E7B56'],
            ],
            [
                'name' => 'Diani Woven Slide',
                'category' => 'Sandals',
                'subcategory' => 'Slides',
                'price' => 2200,
                'sizes' => [36, 37, 38, 39, 40, 41],
                'color' => ['name' => 'Terracotta Tan', 'hex_code' => '#A85D3B'],
            ],
        ];

        DB::transaction(function () use ($styles): void {
            $categories = [];
            $subcategories = [];
            $colors = [];
            $euSizes = collect($styles)->flatMap(fn (array $style): array => $style['sizes'])->unique()->sort()->values();

            foreach ($euSizes as $euSize) {
                Size::query()->firstOrCreate(
                    ['eu_size' => $euSize],
                    [
                        'uk_size' => $euSize - 33,
                        'us_size' => $euSize - 31,
                        'sort_order' => $euSize,
                    ],
                );
            }

            $sizes = Size::query()
                ->whereIn('eu_size', $euSizes)
                ->get()
                ->keyBy(fn (Size $size): int => (int) $size->eu_size);

            foreach ($styles as $style) {
                if (! isset($categories[$style['category']])) {
                    $categories[$style['category']] = Category::query()->firstOrCreate(
                        ['slug' => Str::slug($style['category'])],
                        [
                            'name' => $style['category'],
                            'description' => $style['category'].' collection',
                            'is_active' => true,
                        ],
                    );
                }

                $category = $categories[$style['category']];
                $subcategoryKey = $style['category'].'/'.$style['subcategory'];

                if (! isset($subcategories[$subcategoryKey])) {
                    $subcategories[$subcategoryKey] = Subcategory::query()->firstOrCreate(
                        [
                            'category_id' => $category->id,
                            'slug' => Str::slug($style['subcategory']),
                        ],
                        [
                            'name' => $style['subcategory'],
                            'is_active' => true,
                        ],
                    );
                }

                if (! isset($colors[$style['color']['name']])) {
                    $colors[$style['color']['name']] = Color::query()->firstOrCreate(
                        ['name' => $style['color']['name']],
                        ['hex_code' => $style['color']['hex_code']],
                    );
                }

                $product = Product::query()->updateOrCreate(
                    ['name' => $style['name']],
                    [
                        'category_id' => $category->id,
                        'subcategory_id' => $subcategories[$subcategoryKey]->id,
                        'brand' => null,
                        'description' => null,
                        'is_active' => true,
                    ],
                );

                foreach ($style['sizes'] as $euSize) {
                    $size = $sizes->get($euSize);

                    if (! $size) {
                        throw new \LogicException("EU size {$euSize} was not created.");
                    }

                    $sku = 'LSS-'.Str::upper(Str::slug($product->name)).'-'.Str::upper(Str::slug($style['color']['name'])).'-'.$euSize;
                    $variant = $product->variants()->firstOrNew(['sku' => $sku]);
                    $isNewVariant = ! $variant->exists;
                    $variant->fill([
                        'color_id' => $colors[$style['color']['name']]->id,
                        'size_id' => $size->id,
                        'cost_price' => round($style['price'] * 0.6, 2),
                        'retail_price' => $style['price'],
                        'wholesale_price' => round($style['price'] * 0.8, 2),
                        'reorder_level' => 2,
                    ]);

                    if ($isNewVariant) {
                        $variant->stock_quantity = 0;
                    }

                    $variant->save();
                }
            }
        });
    }
}
