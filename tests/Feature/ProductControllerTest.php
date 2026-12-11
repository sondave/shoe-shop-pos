<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;

test('products are paginated and searchable across pages', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['products.view']);
    $category = Category::query()->create(['name' => 'Flats', 'slug' => 'flats', 'is_active' => true]);

    foreach (range(1, 31) as $index) {
        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Test Style '.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'brand' => 'Studio Sole',
            'is_active' => true,
        ]);
    }

    $this->actingAs($user)->get('/products')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Products/Index')
            ->where('products.total', 31)
            ->where('products.per_page', 15)
            ->has('products.data', 15)
            ->where('filters.search', ''),
        );

    $this->get('/products?products_page=2&products_per_page=25&search=Style')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('products.current_page', 2)
            ->where('products.per_page', 25)
            ->where('filters.search', 'Style')
            ->has('products.data', 6)
            ->where('products.links', fn ($links): bool => collect($links)->contains(
                fn ($link): bool => $link['url'] !== null
                    && str_contains($link['url'], 'products_per_page=25')
                    && str_contains($link['url'], 'search=Style'),
            )),
        );

    $this->get('/products?search=031&products_per_page=25')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('products.total', 1)
            ->where('products.data.0.name', 'Test Style 031')
            ->where('filters.search', '031'),
        );
});

test('products reject unsupported page sizes', function () {
    $user = User::factory()->create();
    grantPermissions($user, ['products.view']);

    $this->actingAs($user)
        ->get('/products?products_per_page=10')
        ->assertSessionHasErrors('products_per_page');
});
