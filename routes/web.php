<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ConsolidationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\PickListController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// Accounts. Sign-up always makes a customer; see App\Enums\UserRole.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Staff pages: only from the IP addresses in ADMIN_ALLOWED_IPS (see config/admin.php), and only for the
// roles named on each group (see App\Enums\UserRole). Everyone else gets a 404.
// The IP check runs first, so anyone off the allowed network gets a 404 before being asked to log in.
Route::middleware(['admin.ip', 'auth'])->group(function () {
    // Picking, for pickers and admins: a picker is handed up to 10 units, picks them shelf by
    // shelf, then asks for more. The units routes come before /{pickList} so "units" isn't read as an id.
    Route::middleware('role:picker,admin')->prefix('picking')->name('picking.')->controller(PickListController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/units/{unit}/pick', 'pick')->name('units.pick');
        Route::delete('/units/{unit}/pick', 'unpick')->name('units.unpick');
        Route::get('/{pickList}', 'show')->name('show');
        Route::delete('/{pickList}', 'destroy')->name('destroy');
    });

    // Admins only: delete a cancelled pick list's record (the trash can under Recently cancelled).
    Route::delete('/picking/{pickList}/record', [PickListController::class, 'remove'])
        ->middleware('role:admin')
        ->name('picking.remove');

    // Consolidation, for pickers and admins: scan a picked garment to find out where it goes,
    // a pigeonhole for an order with more than one unit, or straight to packing.
    Route::middleware('role:picker,admin')->prefix('consolidation')->name('consolidation.')->controller(ConsolidationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/scan', 'scan')->name('scan');
    });

    // Packing, for pickers and admins: look an order up by its ID (?order=42) to see its garments,
    // expected weight and packaging, pack it at its weighed weight, and print its label.
    // {order:id}: packing scans the numeric order ID (customers' URLs use the reference).
    Route::middleware('role:picker,admin')->prefix('packing')->name('packing.')->controller(PackingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{order:id}/pack', 'pack')->name('pack');
        Route::get('/{order:id}/label', 'label')->name('label');
    });

    // Admin only: products, analytics and accounts.
    // Registered before /products/{product}, so "create" isn't treated as a product id.
    Route::middleware('role:admin')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');

        // Accounts: change anyone's role between customer, picker and admin.
        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::patch('/admin/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
    });
});

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// Anyone can fill a cart; only a logged-in account can check out.
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CartController::class, 'index'])->name('checkout');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});
