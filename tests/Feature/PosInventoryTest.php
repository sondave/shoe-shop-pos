<?php

use App\Models\Category;
use App\Models\Color;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Size;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('inventory pages paginate their records and apply stock filters server-side', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['inventory.view']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Test Flat', 'is_active' => true]);

    foreach (range(1, 31) as $index) {
        $size = Size::query()->create([
            'eu_size' => 30 + $index,
            'uk_size' => 1 + $index,
            'us_size' => 3 + $index,
            'sort_order' => 30 + $index,
        ]);
        $variant = $product->variants()->create([
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'TEST-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'cost_price' => 2000,
            'retail_price' => 3500,
            'wholesale_price' => 2800,
            'stock_quantity' => $index === 31 ? 0 : ($index === 1 ? 2 : 5),
            'reorder_level' => 3,
        ]);

        InventoryMovement::query()->create([
            'product_variant_id' => $variant->id,
            'user_id' => $user->id,
            'movement_type' => 'incoming',
            'quantity_change' => 1,
        ]);
    }

    $this->actingAs($user)->get('/inventory')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Index')
            ->where('variants.total', 31)
            ->where('variants.per_page', 15)
            ->has('variants.data', 15)
            ->where('summary.trackedVariants', 31)
            ->where('summary.pairsOnHand', 147)
            ->where('summary.lowStockCount', 1)
            ->where('summary.outOfStockCount', 1)
            ->has('captureOptions', 31),
        );

    $this->get('/inventory?variants_page=2&variants_per_page=25')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('variants.current_page', 2)
            ->where('variants.per_page', 25)
            ->has('variants.data', 6)
        );

    $this->get('/inventory?search=TEST-031')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.search', 'TEST-031')
            ->where('variants.total', 1)
            ->where('variants.data.0.sku', 'TEST-031')
            ->where('summary.trackedVariants', 31),
        );

    $this->get('/inventory?category_id='.$category->id.'&stock_status=out_of_stock')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.category_id', $category->id)
            ->where('filters.stock_status', 'out_of_stock')
            ->where('variants.total', 1)
            ->where('variants.data.0.stock_quantity', 0),
        );

    $this->get('/inventory/movements')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Movements')
            ->where('movements.total', 31)
            ->where('movements.per_page', 15)
            ->has('movements.data', 15),
        );

    $this->get('/inventory/movements?movements_page=2&movements_per_page=25')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('movements.current_page', 2)
            ->where('movements.per_page', 25)
            ->has('movements.data', 6)
            ->where('movements.links', fn ($links): bool => collect($links)->contains(
                fn ($link): bool => $link['url'] !== null
                    && str_contains($link['url'], 'movements_per_page=25'),
            )),
        );
});

test('inventory rejects unsupported page sizes', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['inventory.view']);

    $this->actingAs($user)
        ->get('/inventory?variants_per_page=10')
        ->assertSessionHasErrors('variants_per_page');

    $this->get('/inventory/movements?movements_per_page=10')
        ->assertSessionHasErrors('movements_per_page');
});

test('creating a shoe size flashes a success notification', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['attributes.manage']);

    $response = $this->actingAs($user)->from('/catalog/sizes')->post('/catalog/sizes', [
        'eu_size' => 36,
        'uk_size' => 3,
        'us_size' => 5,
        'sort_order' => 36,
    ]);

    $response->assertRedirect('/catalog/sizes');
    $this->assertDatabaseHas('sizes', ['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);

    $this->get('/catalog/sizes')->assertInertia(
        fn ($page) => $page->where('flash.success', 'Sizes entry created.'),
    );
});

test('authenticated staff can capture incoming inventory and record its movement', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['inventory.capture']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 3500,
        'wholesale_price' => 2800,
        'stock_quantity' => 2,
        'reorder_level' => 3,
    ]);

    $response = $this->actingAs($user)->post('/inventory/capture', [
        'product_variant_id' => $variant->id,
        'quantity' => 4,
        'unit_cost' => 2100,
        'notes' => 'Supplier delivery',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 6]);
    $this->assertDatabaseHas('inventory_movements', [
        'product_variant_id' => $variant->id,
        'user_id' => $user->id,
        'movement_type' => 'incoming',
        'quantity_change' => 4,
        'unit_cost' => '2100.00',
    ]);
});

test('invalid inventory capture leaves stock unchanged', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['inventory.capture']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 3500,
        'wholesale_price' => 2800,
        'stock_quantity' => 2,
        'reorder_level' => 3,
    ]);

    $response = $this->actingAs($user)->from('/inventory')->post('/inventory/capture', [
        'product_variant_id' => $variant->id,
        'quantity' => 0,
    ]);

    $response->assertSessionHasErrors(['quantity']);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 2]);
    $this->assertDatabaseCount('inventory_movements', 0);
});

test('checkout saves payment and sale records while deducting stock', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access', 'pos.apply_discount']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 5,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->post('/pos/checkout', [
        'discount' => 100,
        'items' => [['variant_id' => $variant->id, 'quantity' => 2, 'price_mode' => 'retail', 'unit_price' => 1050]],
        'payments' => [['method' => 'mpesa', 'amount' => 2320]],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 3]);
    $this->assertDatabaseHas('sales', [
        'user_id' => $user->id,
        'subtotal' => '2100.00',
        'discount' => '100.00',
        'tax' => '320.00',
        'total' => '2320.00',
        'status' => 'completed',
    ]);
    $this->assertDatabaseHas('sale_items', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
        'unit_price' => '1050.00',
        'line_total' => '2100.00',
    ]);
    $this->assertDatabaseHas('sale_payments', ['method' => 'mpesa', 'amount' => '2320.00']);
    $this->assertDatabaseHas('inventory_movements', [
        'product_variant_id' => $variant->id,
        'movement_type' => 'sale',
        'quantity_change' => -2,
    ]);
});

test('checkout accepts a wholesale selling price above its configured minimum', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->post('/pos/checkout', [
        'discount' => 0,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => 'wholesale', 'unit_price' => 950]],
        'payments' => [['method' => 'cash', 'amount' => 1102]],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('sale_items', [
        'product_variant_id' => $variant->id,
        'price_mode' => 'wholesale',
        'unit_price' => '950.00',
        'line_total' => '950.00',
    ]);
});

test('checkout rejects selling prices below the selected tier minimum', function (string $priceMode, int $unitPrice) {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->from('/pos')->post('/pos/checkout', [
        'discount' => 0,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => $priceMode, 'unit_price' => $unitPrice]],
        'payments' => [['method' => 'cash', 'amount' => 1160]],
    ]);

    $response->assertSessionHasErrors([
        'items.0.unit_price' => "The selling price cannot be below the configured {$priceMode} price.",
    ]);
    $this->assertDatabaseCount('sales', 0);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 1]);
})->with([
    'retail floor' => ['retail', 999],
    'wholesale floor' => ['wholesale', 799],
]);

test('checkout rejects a discount equal to the full selling subtotal', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access', 'pos.apply_discount']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);
    $response = $this->actingAs($user)->from('/pos')->post('/pos/checkout', [
        'discount' => 1000,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 1000]],
        'payments' => [['method' => 'cash', 'amount' => 0.01]],
    ]);

    $response->assertSessionHasErrors(['discount' => 'The discount must be less than the subtotal.']);
    $this->assertDatabaseCount('sales', 0);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 1]);
});

test('checkout rejects a sale that exceeds current stock without creating a sale', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->from('/pos')->post('/pos/checkout', [
        'discount' => 0,
        'items' => [['variant_id' => $variant->id, 'quantity' => 2, 'price_mode' => 'retail', 'unit_price' => 1000]],
        'payments' => [['method' => 'cash', 'amount' => 2320]],
    ]);

    $response->assertSessionHasErrors(['items.0.quantity']);
    $this->assertDatabaseCount('sales', 0);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 1]);
    $this->assertDatabaseCount('inventory_movements', 0);
});

test('checkout rejects discounts that would reduce an item below its tier minimum', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access', 'pos.apply_discount']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $secondSize = Size::query()->create(['eu_size' => 37, 'uk_size' => 4, 'us_size' => 6, 'sort_order' => 37]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);
    $secondVariant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $secondSize->id,
        'sku' => 'AVA-BLK-37',
        'barcode' => '1000000000012',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->from('/pos')->post('/pos/checkout', [
        'discount' => 13,
        'items' => [
            ['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 1001],
            ['variant_id' => $secondVariant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 5000],
        ],
        'payments' => [['method' => 'cash', 'amount' => 6946.08]],
    ]);

    $response->assertSessionHasErrors([
        'discount' => 'The discount cannot reduce the sale below the configured price tiers.',
    ]);
    $this->assertDatabaseCount('sales', 0);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 1]);
    $this->assertDatabaseHas('product_variants', ['id' => $secondVariant->id, 'stock_quantity' => 1]);
});

test('checkout rejects payment totals that do not match the amount due', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->from('/pos')->post('/pos/checkout', [
        'discount' => 0,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 1000]],
        'payments' => [['method' => 'cash', 'amount' => 1000]],
    ]);

    $response->assertSessionHasErrors(['payments']);
    $this->assertDatabaseCount('sales', 0);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 1]);
});

test('size exchange returns the old size to stock and deducts the replacement', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access', 'pos.exchange_size']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size36 = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $size37 = Size::query()->create(['eu_size' => 37, 'uk_size' => 4, 'us_size' => 6, 'sort_order' => 37]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $oldVariant = $product->variants()->create([
        'color_id' => $color->id, 'size_id' => $size36->id, 'sku' => 'AVA-BLK-36', 'barcode' => '1000000000011',
        'cost_price' => 2000, 'retail_price' => 3500, 'wholesale_price' => 2800, 'stock_quantity' => 0, 'reorder_level' => 2,
    ]);
    $newVariant = $product->variants()->create([
        'color_id' => $color->id, 'size_id' => $size37->id, 'sku' => 'AVA-BLK-37', 'barcode' => '1000000000012',
        'cost_price' => 2000, 'retail_price' => 3500, 'wholesale_price' => 2800, 'stock_quantity' => 3, 'reorder_level' => 2,
    ]);
    $sale = Sale::query()->create([
        'receipt_number' => 'LS-TEST-1', 'user_id' => $user->id, 'subtotal' => 3500, 'discount' => 0,
        'tax' => 560, 'total' => 4060, 'status' => 'completed',
    ]);
    $saleItem = SaleItem::query()->create([
        'sale_id' => $sale->id, 'product_variant_id' => $oldVariant->id, 'product_name' => $product->name,
        'sku' => $oldVariant->sku, 'color_name' => $color->name, 'eu_size' => 36, 'price_mode' => 'retail',
        'quantity' => 1, 'unit_price' => 3500, 'line_total' => 3500,
    ]);

    $response = $this->actingAs($user)->post("/pos/sale-items/{$saleItem->id}/exchange", [
        'to_variant_id' => $newVariant->id,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('product_variants', ['id' => $oldVariant->id, 'stock_quantity' => 1]);
    $this->assertDatabaseHas('product_variants', ['id' => $newVariant->id, 'stock_quantity' => 2]);
    $this->assertDatabaseHas('sale_items', ['id' => $saleItem->id, 'product_variant_id' => $newVariant->id, 'eu_size' => '37.0']);
    $this->assertDatabaseHas('sale_exchanges', [
        'sale_item_id' => $saleItem->id,
        'from_variant_id' => $oldVariant->id,
        'to_variant_id' => $newVariant->id,
        'quantity' => 1,
    ]);
    $this->assertDatabaseCount('inventory_movements', 2);
});

test('product setup rejects opening stock quantities', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    grantPermissions($user, ['products.manage']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);

    $response = $this->actingAs($user)->post('/products', [
        'category_id' => $category->id,
        'name' => 'Ava Loafer',
        'is_active' => true,
        'variants' => [[
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'AVA-BLK-36',
            'barcode' => '1000000000011',
            'cost_price' => 2000,
            'retail_price' => 3500,
            'wholesale_price' => 2800,
            'reorder_level' => 3,
            'stock_quantity' => 88,
        ]],
    ]);

    $response->assertSessionHasErrors(['variants.0']);
    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('product_variants', 0);

    $validResponse = $this->actingAs($user)->post('/products', [
        'category_id' => $category->id,
        'name' => 'Ava Loafer',
        'is_active' => true,
        'image' => UploadedFile::fake()->image('ava-loafer.png'),
        'variants' => [[
            'color_id' => $color->id,
            'size_id' => $size->id,
            'sku' => 'AVA-BLK-36',
            'barcode' => '1000000000011',
            'cost_price' => 2000,
            'retail_price' => 3500,
            'wholesale_price' => 2800,
            'reorder_level' => 3,
        ]],
    ]);

    $validResponse->assertRedirect();
    $this->assertDatabaseHas('product_variants', ['sku' => 'AVA-BLK-36', 'stock_quantity' => 0, 'reorder_level' => 3]);
    $this->assertDatabaseCount('inventory_movements', 0);
    $imagePath = Product::query()->where('name', 'Ava Loafer')->value('image_path');
    expect($imagePath)->not->toBeNull();
    Storage::disk('public')->assertExists($imagePath);
    $this->assertDatabaseCount('inventory_movements', 0);
});

test('checkout does not allow card as a payment method', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Ava Loafer', 'is_active' => true]);
    $variant = $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'AVA-BLK-36',
        'barcode' => '1000000000011',
        'cost_price' => 2000,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 1,
        'reorder_level' => 2,
    ]);

    $response = $this->actingAs($user)->from('/pos')->post('/pos/checkout', [
        'discount' => 0,
        'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 1000]],
        'payments' => [['method' => 'card', 'amount' => 1160]],
    ]);

    $response->assertSessionHasErrors(['payments.0.method']);
    $this->assertDatabaseCount('sales', 0);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 1]);
});
