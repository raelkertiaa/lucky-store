<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\SettingController; 
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductSizeController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;

// ===== Publik =====
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
// {product:slug} = cari produk berdasarkan kolom slug, bukan id → URL /produk/black-emotion
Route::get('/produk/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');

// ===== Pelanggan (wajib login) =====
Route::middleware('auth')->group(function () {
    // Breeze masih memakai nama route 'dashboard' di beberapa link,
    // jadi kita alihkan saja ke beranda supaya tidak error.
    Route::get('/dashboard', fn () => redirect()->route('home'))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/keranjang/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{item}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/pre-order', [CartController::class, 'createPreorder'])->name('preorder.create');
    Route::post('/pre-order', [CartController::class, 'storePreorder'])->name('preorder.store');

    Route::post('/pesanan/{order}/bayar', [PaymentController::class, 'store'])->name('orders.pay');
});

// ===== Admin (wajib login + harus admin) =====
// prefix('admin')  → semua URL diawali /admin
// name('admin.')   → semua nama route diawali admin. (contoh: admin.dashboard)
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');

        // Satu baris resource = 7 route CRUD sekaligus. except('show') = tanpa halaman detail
        Route::resource('kategori', CategoryController::class)
            ->except('show')
            ->names('categories')                     // nama route: admin.categories.index, dst.
            ->parameters(['kategori' => 'category']); // {kategori} dibaca sebagai $category

        Route::resource('ukuran', ProductSizeController::class)
            ->except('show')
            ->names('sizes')
            ->parameters(['ukuran' => 'size']);

        Route::resource('produk', ProductController::class)
            ->except('show')
            ->names('products')
            ->parameters(['produk' => 'product']);

        Route::post('pesanan/{order}/siapkan', [AdminOrderController::class, 'prepare'])->name('orders.prepare');

        // Tombol cepat aktif/nonaktif dari halaman daftar
        Route::patch('produk/{product}/toggle', [ProductController::class, 'toggle'])
            ->name('products.toggle');

        Route::get('stok', [StockController::class, 'index'])->name('stocks.index');
        Route::get('stok/riwayat', [StockController::class, 'history'])->name('stocks.history');
        Route::post('stok/{stock}/restock', [StockController::class, 'restock'])->name('stocks.restock');
        Route::post('stok/{stock}/koreksi', [StockController::class, 'adjust'])->name('stocks.adjust');

        Route::get('pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');

        Route::get('pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('pesanan/{order}/cek', [AdminOrderController::class, 'check'])->name('orders.check');
        Route::patch('pesanan/{order}/potongan', [AdminOrderController::class, 'discount'])->name('orders.discount');
        Route::post('pesanan/{order}/batal', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    });

// Route login/register/lupa password dari Breeze
require __DIR__.'/auth.php';
