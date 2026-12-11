<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    foreach ([
        'categories' => 'categories.manage',
        'subcategories' => 'subcategories.manage',
        'colors' => 'attributes.manage',
        'sizes' => 'attributes.manage',
    ] as $type => $permission) {
        Route::middleware("permission:{$permission}")->group(function () use ($type) {
            Route::get("catalog/{$type}", [CatalogController::class, 'index'])
                ->defaults('type', $type)
                ->name("catalog.{$type}.index");
            Route::post("catalog/{$type}", [CatalogController::class, 'store'])
                ->defaults('type', $type)
                ->name("catalog.{$type}.store");
            Route::put("catalog/{$type}/{record}", [CatalogController::class, 'update'])
                ->defaults('type', $type)
                ->name("catalog.{$type}.update");
            Route::delete("catalog/{$type}/{record}", [CatalogController::class, 'destroy'])
                ->defaults('type', $type)
                ->name("catalog.{$type}.destroy");
        });
    }

    Route::get('products', [ProductController::class, 'index'])
        ->middleware('permission:products.view|products.manage')
        ->name('products.index');
    Route::post('products', [ProductController::class, 'store'])
        ->middleware('permission:products.manage')
        ->name('products.store');
    Route::put('products/{product}', [ProductController::class, 'update'])
        ->middleware('permission:products.manage')
        ->name('products.update');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])
        ->middleware('permission:products.manage')
        ->name('products.destroy');

    Route::get('inventory', [InventoryController::class, 'index'])
        ->middleware('permission:inventory.view')
        ->name('inventory.index');
    Route::get('inventory/movements', [InventoryController::class, 'movements'])
        ->middleware('permission:inventory.view')
        ->name('inventory.movements');
    Route::post('inventory/capture', [InventoryController::class, 'store'])
        ->middleware('permission:inventory.capture')
        ->name('inventory.capture');

    Route::get('reports', function () {
        $user = request()->user();

        return $user->can('reports.sales')
            ? to_route('reports.sales')
            : ($user->can('reports.inventory')
                ? to_route('reports.inventory')
                : to_route('reports.performance'));
    })->middleware('permission:reports.sales|reports.inventory|reports.profit')->name('reports.index');
    Route::get('reports/sales', [ReportsController::class, 'sales'])
        ->middleware('permission:reports.sales')
        ->name('reports.sales');
    Route::get('reports/inventory', [ReportsController::class, 'inventory'])
        ->middleware('permission:reports.inventory')
        ->name('reports.inventory');
    Route::get('reports/performance', [ReportsController::class, 'performance'])
        ->middleware('permission:reports.profit')
        ->name('reports.performance');

    Route::get('pos', [PosController::class, 'index'])
        ->middleware('permission:pos.access')
        ->name('pos.index');
    Route::post('pos/checkout', [PosController::class, 'checkout'])
        ->middleware('permission:pos.access')
        ->name('pos.checkout');
    Route::post('pos/sale-items/{saleItem}/exchange', [PosController::class, 'exchange'])
        ->middleware(['permission:pos.access', 'permission:pos.exchange_size'])
        ->name('pos.exchange');

    Route::prefix('users')->name('users.')->middleware('permission:users.manage')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('roles')->name('roles.')->middleware('permission:roles.manage')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('permissions')->name('permissions.')->middleware('permission:permissions.manage')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->name('index');
        Route::post('/', [PermissionController::class, 'store'])->name('store');
        Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
