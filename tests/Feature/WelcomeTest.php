<?php

use App\Models\Product;
use App\Models\Size;
use Database\Seeders\LandingCatalogSeeder;

test('the public landing page renders products and sizes from the catalog', function () {
    $this->seed(LandingCatalogSeeder::class);
    $this->seed(LandingCatalogSeeder::class);

    $response = $this->get('/');

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->has('products', 6)
            ->where('products.2.name', 'Karura Stiletto Pump')
            ->where('products.2.category', 'heels')
            ->where('products.2.price', 4200)
            ->where('products.2.sizes', [37, 38, 39, 40])
            ->where('products.2.color', 'Deep Burgundy'));

    $product = Product::query()->where('name', 'Karura Stiletto Pump')->firstOrFail();
    $size = Size::query()->where('eu_size', 37)->firstOrFail();

    $this->assertDatabaseCount('products', 6);
    $this->assertDatabaseCount('product_variants', 28);
    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'size_id' => $size->id,
        'retail_price' => '4200.00',
        'cost_price' => '2520.00',
        'wholesale_price' => '3360.00',
        'stock_quantity' => 0,
    ]);
});
