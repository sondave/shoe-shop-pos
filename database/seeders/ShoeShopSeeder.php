<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Color;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Size;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShoeShopSeeder extends Seeder
{
    public function run(): void
    {
        $categoryData = [
            'Flats' => ['Loafers', 'Ballet Flats'],
            'Heels' => ['Block Heels', 'Pumps'],
            'Sandals' => ['Slides', 'Strappy Sandals'],
        ];
        $categories = [];

        foreach ($categoryData as $categoryName => $subcategoryNames) {
            $category = Category::query()->updateOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'description' => $categoryName.' collection', 'is_active' => true],
            );
            $categories[$categoryName] = $category;

            foreach ($subcategoryNames as $subcategoryName) {
                Subcategory::query()->updateOrCreate(
                    ['category_id' => $category->id, 'slug' => Str::slug($subcategoryName)],
                    ['name' => $subcategoryName, 'description' => null, 'is_active' => true],
                );
            }
        }

        $colors = collect([
            ['name' => 'Black', 'hex_code' => '#222222'],
            ['name' => 'Tan', 'hex_code' => '#B97946'],
            ['name' => 'White', 'hex_code' => '#F4F1EA'],
            ['name' => 'Burgundy', 'hex_code' => '#7D263A'],
        ])->mapWithKeys(fn (array $color): array => [
            $color['name'] => Color::query()->updateOrCreate(['name' => $color['name']], $color),
        ]);

        foreach (range(36, 42) as $euSize) {
            Size::query()->updateOrCreate(
                ['eu_size' => $euSize],
                [
                    'uk_size' => $euSize - 33,
                    'us_size' => $euSize - 31,
                    'sort_order' => $euSize,
                ],
            );
        }

        $styles = [
            ['name' => 'Ava Classic Loafer', 'brand' => 'Mara', 'category' => 'Flats', 'subcategory' => 'Loafers', 'colors' => ['Black', 'Tan'], 'retail' => 4200, 'wholesale' => 3300, 'cost' => 2500],
            ['name' => 'Luna Block Heel', 'brand' => 'Soleil', 'category' => 'Heels', 'subcategory' => 'Block Heels', 'colors' => ['Black', 'Burgundy'], 'retail' => 5800, 'wholesale' => 4600, 'cost' => 3500],
            ['name' => 'Mira Everyday Sandal', 'brand' => 'Nia', 'category' => 'Sandals', 'subcategory' => 'Slides', 'colors' => ['Tan', 'White'], 'retail' => 3600, 'wholesale' => 2800, 'cost' => 2000],
        ];
        $user = User::query()->firstOrFail();
        $sizes = Size::query()->orderBy('sort_order')->get();
        $barcode = 1000000000000;

        foreach ($styles as $style) {
            $category = $categories[$style['category']];
            $subcategory = Subcategory::query()
                ->where('category_id', $category->id)
                ->where('slug', Str::slug($style['subcategory']))
                ->firstOrFail();
            $product = Product::query()->updateOrCreate(
                ['name' => $style['name']],
                [
                    'category_id' => $category->id,
                    'subcategory_id' => $subcategory->id,
                    'brand' => $style['brand'],
                    'description' => 'Comfortable everyday ladies shoe.',
                    'is_active' => true,
                ],
            );

            foreach ($style['colors'] as $colorName) {
                foreach ($sizes as $size) {
                    $sku = 'LSS-'.Str::upper(Str::slug($product->name)).'-'.Str::upper(Str::slug($colorName)).'-'.str_replace('.0', '', (string) $size->eu_size);
                    $variant = $product->variants()->firstOrNew(['sku' => $sku]);
                    $isNewVariant = ! $variant->exists;
                    $variant->fill([
                        'color_id' => $colors->get($colorName)->id,
                        'size_id' => $size->id,
                        'barcode' => (string) $barcode++,
                        'cost_price' => $style['cost'],
                        'retail_price' => $style['retail'],
                        'wholesale_price' => $style['wholesale'],
                        'reorder_level' => 2,
                    ]);

                    if ($isNewVariant) {
                        $variant->stock_quantity = 4;
                    }

                    $variant->save();

                    if ($isNewVariant) {
                        InventoryMovement::query()->create([
                            'product_variant_id' => $variant->id,
                            'user_id' => $user->id,
                            'movement_type' => 'initial',
                            'quantity_change' => 4,
                            'unit_cost' => $style['cost'],
                            'notes' => 'Seeded starting inventory.',
                        ]);
                    }
                }
            }
        }
    }
}
