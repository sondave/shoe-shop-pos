<?php

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Size;
use App\Models\User;

function createDashboardVariant(): ProductVariant
{
    $category = Category::query()->create(['name' => 'Dashboard Flats', 'slug' => 'dashboard-flats', 'is_active' => true]);
    $color = Color::query()->create(['name' => 'Dashboard Black', 'hex_code' => '#222222']);
    $size = Size::query()->create(['eu_size' => 36, 'uk_size' => 3, 'us_size' => 5, 'sort_order' => 36]);
    $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Dashboard Loafer', 'is_active' => true]);

    return $product->variants()->create([
        'color_id' => $color->id,
        'size_id' => $size->id,
        'sku' => 'DASHBOARD-LOAFER-36',
        'cost_price' => 400,
        'retail_price' => 1000,
        'wholesale_price' => 800,
        'stock_quantity' => 5,
        'reorder_level' => 2,
    ]);
}

function createDashboardSale(User $user, ProductVariant $variant, string $createdAt, int $total, int $quantity, string $method = 'cash', string $status = 'completed'): Sale
{
    $sale = Sale::query()->create([
        'receipt_number' => 'DASHBOARD-'.str_replace([' ', ':', '-'], '', $createdAt).'-'.$total.'-'.$status,
        'user_id' => $user->id,
        'subtotal' => $total,
        'discount' => 0,
        'tax' => 0,
        'total' => $total,
        'status' => $status,
    ]);
    $sale->created_at = $createdAt;
    $sale->save();

    $sale->items()->create([
        'product_variant_id' => $variant->id,
        'product_name' => $variant->product->name,
        'sku' => $variant->sku,
        'color_name' => $variant->color->name,
        'eu_size' => 36,
        'price_mode' => 'retail',
        'quantity' => $quantity,
        'unit_price' => $total,
        'line_total' => $total,
    ]);

    SalePayment::query()->create([
        'sale_id' => $sale->id,
        'method' => $method,
        'amount' => $total,
    ]);

    return $sale;
}

test('guests are redirected to the login page', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['dashboard.view']);
    $this->actingAs($user);

    $this->get('/dashboard')
        ->assertStatus(200)
        ->assertInertia(fn ($page) => $page
            ->where('filters.from', now()->subDays(6)->toDateString())
            ->where('filters.to', now()->toDateString())
            ->missing('stats.inventoryValue'),
        );
});

test('dashboard access is forbidden without its permission', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertForbidden();
});

test('dashboard sales results use the selected date range and exclude other dates and incomplete sales', function () {
    $this->travelTo('2026-01-10 12:00:00');
    $user = User::factory()->create();
    grantPermissions($user, ['dashboard.view']);
    $variant = createDashboardVariant();
    createDashboardSale($user, $variant, '2026-01-01 08:00:00', 1000, 1, 'cash');
    createDashboardSale($user, $variant, '2026-01-03 23:59:59', 2000, 2, 'mpesa');
    createDashboardSale($user, $variant, '2025-12-31 23:59:59', 5000, 10, 'mpesa');
    createDashboardSale($user, $variant, '2026-01-02 12:00:00', 9000, 8, 'cash', 'pending');

    $this->actingAs($user)
        ->get('/dashboard?from=2026-01-01&to=2026-01-03')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters', ['from' => '2026-01-01', 'to' => '2026-01-03'])
            ->where('stats.periodRevenue', 3000)
            ->where('stats.periodOrders', 2)
            ->where('stats.periodPairs', 3)
            ->where('charts.dailySales.labels', ['Jan 1', 'Jan 2', 'Jan 3'])
            ->where('charts.dailySales.values', [1000, 0, 2000])
            ->where('charts.payments.values', [1000, 2000])
            ->where('charts.categories.labels', ['Dashboard Flats'])
            ->where('charts.categories.values', [3])
            ->where('charts.stockByCategory.values', [5]),
        );
});

test('dashboard rejects reversed and excessively long date ranges', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['dashboard.view']);
    $this->actingAs($user)->from('/dashboard')
        ->get('/dashboard?from=2026-01-03&to=2026-01-01')
        ->assertSessionHasErrors(['to' => 'The end date must be on or after the start date.']);

    $this->from('/dashboard')
        ->get('/dashboard?from=2025-01-01&to=2026-01-03')
        ->assertSessionHasErrors(['to' => 'Choose a date range of 367 days or fewer.']);
});
