<?php

declare(strict_types=1);

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::resource('categories', CategoryController::class)->only(['index']);
Route::resource('suppliers', SupplierController::class)->only(['index']);

Route::middleware('auth')->group(function () {
    Route::resource('catalog', CatalogController::class)->except(['index', 'show']);
    Route::resource('categories', CategoryController::class)->except(['index', 'show']);
    Route::resource('suppliers', SupplierController::class)->except(['index', 'show']);
});

Route::resource('catalog', CatalogController::class)->only(['index', 'show']);

Route::get('/health', fn () => response()->json([
    'status' => 'OK',
    'service' => 'PC Components Store API',
    'timestamp' => now()->toIso8601String(),
]));

Route::get('/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');

Route::prefix('products')->name('products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::post('/', [ProductController::class, 'store'])
        ->middleware('inventory.client')
        ->name('store');
    Route::get('/{id}', [ProductController::class, 'show'])
        ->whereNumber('id')
        ->name('show');
    Route::match(['put', 'patch'], '/{id}', [ProductController::class, 'update'])
        ->whereNumber('id')
        ->middleware('inventory.client')
        ->name('update');
    Route::delete('/{id}', [ProductController::class, 'destroy'])
        ->whereNumber('id')
        ->middleware('inventory.client')
        ->name('destroy');
});
