<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DiscountController;
use App\Http\Controllers\Admin\ShippingSettingController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// Cart (guests and logged-in customers)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/items/{key}', [CartController::class, 'update'])->where('key', '[a-f0-9]{12}')->name('cart.update');
Route::delete('/cart/items/{key}', [CartController::class, 'destroy'])->where('key', '[a-f0-9]{12}')->name('cart.destroy');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Admin panel (logged in AND role = admin)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('discounts', DiscountController::class)->except(['show']);
    Route::patch('discounts/{discount}/toggle', [DiscountController::class, 'toggle'])->name('discounts.toggle');

    Route::get('shipping', [ShippingSettingController::class, 'edit'])->name('shipping.edit');
    Route::put('shipping', [ShippingSettingController::class, 'update'])->name('shipping.update');
});