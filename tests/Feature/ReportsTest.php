<?php

use App\Models\Category;
use App\Models\Color;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Size;
use App\Models\Subcategory;
use App\Models\User;

function createReportVariant(int $sizeValue, string $sku, string $barcode, int $stock = 5): ProductVariant
{
    $category = Category::query()->firstOrCreate(
        ['slug' => 'report-flats'],
        ['name' => 'Report Flats', 'is_active' => true],
    );
    $subcategory = Subcategory::query()->firstOrCreate(
        ['category_id' => $category->id, 'slug' => 'report-loafers'],
        ['name' => 'Report Loafers', 'is_active' => true],
    );
    $color = Color::query()->firstOrCreate(['name' => 'Report Black'], ['hex_code' => '#222222']);
    $size = Size::query()->firstOrCreate(
        ['eu_size' => $sizeValue],
        ['uk_size' => $sizeValue - 33, 'us_size' => $sizeValue - 31, 'sort_order' => $sizeValue],
    );
    $product = Product::query()->firstOrCreate(
        ['name' => 'Report Ava Loafer'],
        ['category_id' => $category->id, 'subcategory_id' => $subcategory->id, 'is_active' => true],
    );

    return $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => $sku,
        'barcode' => $barcode,
        'cost_price' => 400,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => $stock,
        'reorder_level' => 2,
    ]);
}

test('reports reconcile daily and cashier totals and calculate item margin from checkout cost snapshots', function () {
    $user = User::factory()->create();
    grantPermissions($user, [
        'pos.access',
        'pos.apply_discount',
        'reports.sales',
        'reports.inventory',
        'reports.profit',
    ]);
    $variant = createReportVariant(36, 'REPORT-AVA-36', '2000000000036');
    $secondVariant = createReportVariant(37, 'REPORT-AVA-37', '2000000000037');
    createReportVariant(38, 'REPORT-AVA-38', '2000000000038', 0);

    $checkout = $this->actingAs($user)->post('/pos/checkout', [
        'discount' => 100,
        'discount_reason' => 'Seasonal promotion',
        'mpesa_reference' => 'QWE123XYZ',
        'items' => [
            ['variant_id' => $variant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 1050],
            ['variant_id' => $secondVariant->id, 'quantity' => 1, 'price_mode' => 'retail', 'unit_price' => 1050],
        ],
        'payments' => [
            ['method' => 'cash', 'amount' => 1000],
            ['method' => 'mpesa', 'amount' => 1320],
        ],
    ]);
    $checkout->assertRedirect();

    $this->assertDatabaseHas('sale_items', [
        'product_variant_id' => $variant->id,
        'unit_cost' => '400.00',
    ]);
    $this->assertDatabaseHas('sale_payments', [
        'method' => 'mpesa',
        'reference_code' => 'QWE123XYZ',
    ]);

    $this->get('/reports/sales?from='.now()->toDateString().'&to='.now()->toDateString())
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Sales')
            ->where('zReport.daily.0.transactions', 1)
            ->where('zReport.daily.0.pairs_sold', 2)
            ->where('zReport.daily.0.gross_sales', 2100)
            ->where('zReport.daily.0.discounts', 100)
            ->where('zReport.daily.0.net_sales', 2000)
            ->where('zReport.daily.0.cash', 1000)
            ->where('zReport.daily.0.mpesa', 1320)
            ->where('zReport.cashiers.0.cashier', $user->name)
            ->where('sales.data.0.payments.1.reference_code', 'QWE123XYZ')
            ->where('discounts.data.0.discount_reason', 'Seasonal promotion')
            ->where('discounts.data.0.items.0.discount_amount', '50.00')
            ->where('discounts.data.0.items.1.discount_amount', '50.00'),
        );

    $this->get('/reports/performance?from='.now()->toDateString().'&to='.now()->toDateString())
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Performance')
            ->where('performance.categories.0.net_revenue', 2000)
            ->where('performance.categories.0.cost_of_goods_sold', 800)
            ->where('performance.categories.0.gross_profit', 1200)
            ->where('performance.categories.0.margin_percent', 60)
            ->where('performance.top_variants.0.pairs_sold', 1),
        );

    $this->get('/reports/inventory?from='.now()->toDateString().'&to='.now()->toDateString())
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Inventory')
            ->where('inventory.out_of_stock_count', 1)
            ->where('inventory.variants.total', 3)
            ->has('inventory.variants.data', 3),
        );
});

test('exchange reports retain signed adjustment and notes without changing payment records', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['pos.access', 'pos.exchange_size', 'reports.sales']);
    $originalVariant = createReportVariant(36, 'REPORT-EX-36', '2000000000136', 0);
    $replacementVariant = createReportVariant(37, 'REPORT-EX-37', '2000000000137', 2);
    $sale = Sale::query()->create([
        'receipt_number' => 'LS-REPORT-EXCHANGE',
        'user_id' => $user->id,
        'subtotal' => 1000,
        'discount' => 0,
        'tax' => 160,
        'total' => 1160,
        'status' => 'completed',
    ]);
    $saleItem = SaleItem::query()->create([
        'sale_id' => $sale->id,
        'product_variant_id' => $originalVariant->id,
        'product_name' => $originalVariant->product->name,
        'sku' => $originalVariant->sku,
        'color_name' => $originalVariant->color->name,
        'eu_size' => 36,
        'price_mode' => 'retail',
        'quantity' => 1,
        'unit_price' => 1000,
        'line_total' => 1000,
    ]);

    $this->actingAs($user)->post("/pos/sale-items/{$saleItem->id}/exchange", [
        'to_variant_id' => $replacementVariant->id,
        'price_adjustment' => -150,
        'notes' => 'Replacement size was lower priced.',
    ])->assertRedirect();

    $this->assertDatabaseHas('sale_exchanges', [
        'sale_item_id' => $saleItem->id,
        'price_adjustment' => '-150.00',
        'notes' => 'Replacement size was lower priced.',
    ]);
    $this->assertDatabaseCount('sale_payments', 0);

    $this->get('/reports/sales?from='.now()->toDateString().'&to='.now()->toDateString())
        ->assertInertia(fn ($page) => $page
            ->where('exchanges.data.0.price_adjustment', '-150.00')
            ->where('exchanges.data.0.notes', 'Replacement size was lower priced.'),
        );
});

test('reports reject inverted and excessively broad date ranges', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['reports.sales']);

    $this->actingAs($user)
        ->from('/reports/sales')
        ->get('/reports/sales?from=2026-02-02&to=2026-02-01')
        ->assertSessionHasErrors('to');

    $this->from('/reports/sales')
        ->get('/reports/sales?from=2024-01-01&to=2026-01-01')
        ->assertSessionHasErrors('to');
});

test('inventory and performance reports have separate pages', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['reports.sales', 'reports.inventory', 'reports.profit']);

    $this->actingAs($user)
        ->get('/reports/inventory')
        ->assertInertia(fn ($page) => $page->component('Reports/Inventory')->has('inventory'));

    $this->get('/reports/performance')
        ->assertInertia(fn ($page) => $page->component('Reports/Performance')->has('performance'));

    $this->get('/reports')->assertRedirect('/reports/sales');
});

test('inventory report omits cost data without the profit permission', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['reports.inventory']);
    $variant = createReportVariant(36, 'REPORT-PRIVATE-COST', '2000000000436');

    $this->actingAs($user)->get('/reports/inventory')
        ->assertInertia(fn ($page) => $page
            ->where('inventory.variants.data.0.sku', $variant->sku)
            ->missing('inventory.variants.data.0.cost_price')
            ->missing('inventory.variants.data.0.cost_value')
            ->missing('inventory.totals.cost_value'),
        );
});

test('inventory report paginates valuation and movement tables independently', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['reports.inventory']);

    foreach (range(1, 31) as $index) {
        $variant = createReportVariant(
            35 + $index,
            'REPORT-PAGE-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            '2000000001'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
        );

        InventoryMovement::query()->create([
            'product_variant_id' => $variant->id,
            'user_id' => $user->id,
            'movement_type' => 'incoming',
            'quantity_change' => 1,
        ]);
    }

    $dateRange = '?from='.now()->toDateString().'&to='.now()->toDateString();
    $this->actingAs($user)->get('/reports/inventory'.$dateRange)
        ->assertInertia(fn ($page) => $page
            ->where('inventory.variants.total', 31)
            ->where('inventory.variants.per_page', 15)
            ->has('inventory.variants.data', 15)
            ->where('movements.total', 31)
            ->where('movements.per_page', 15)
            ->has('movements.data', 15),
        );

    $this->get('/reports/inventory'.$dateRange.'&variants_page=2&variants_per_page=25&movements_page=2&movements_per_page=15')
        ->assertInertia(fn ($page) => $page
            ->where('inventory.variants.current_page', 2)
            ->where('inventory.variants.per_page', 25)
            ->where('inventory.variants.from', 26)
            ->has('inventory.variants.data', 6)
            ->where('movements.current_page', 2)
            ->where('movements.per_page', 15)
            ->where('movements.from', 16)
            ->has('movements.data', 15)
            ->where('inventory.variants.links', fn ($links): bool => collect($links)->contains(
                fn ($link): bool => $link['url'] !== null
                    && str_contains($link['url'], 'variants_per_page=25')
                    && str_contains($link['url'], 'movements_per_page=15'),
            ))
            ->where('movements.links', fn ($links): bool => collect($links)->contains(
                fn ($link): bool => $link['url'] !== null
                    && str_contains($link['url'], 'variants_per_page=25')
                    && str_contains($link['url'], 'movements_per_page=15'),
            )),
        );
});

test('inventory report rejects unsupported page sizes', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['reports.inventory']);

    $this->actingAs($user)
        ->get('/reports/inventory?variants_per_page=10')
        ->assertSessionHasErrors('variants_per_page');

    $this->get('/reports/inventory?movements_per_page=10')
        ->assertSessionHasErrors('movements_per_page');
});
