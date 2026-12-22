<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Panel;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ---------- Publik ----------
Route::get('/', [MenuController::class, 'home'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/{product}', [MenuController::class, 'show'])->name('menu.show');

// Gambar lama di storage/app/public (cadangan jika symlink storage tidak ada)
Route::get('/media/{path}', function (string $path) {
    abort_if(str_contains($path, '..') || ! Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('path', '.*')->name('media');

// Webhook Midtrans (tanpa CSRF, diverifikasi dengan signature)
Route::post('/midtrans/notification', [OrderController::class, 'notification'])->name('midtrans.notification');

// ---------- Autentikasi ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process')->middleware('throttle:10,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
    Route::get('/register/otp', [AuthController::class, 'showOtp'])->name('register.otp');
    Route::post('/register/otp', [AuthController::class, 'verifyOtp'])->name('register.otp.verify')->middleware('throttle:10,1');
    Route::post('/register/otp/resend', [AuthController::class, 'resendOtp'])->name('register.otp.resend')->middleware('throttle:5,1');
    Route::get('/register/berhasil', [AuthController::class, 'registerSuccess'])->name('register.success');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ---------- Customer ----------
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/keranjang/item/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/item/{item}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [OrderController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/riwayat', [OrderController::class, 'history'])->name('orders.history');
    Route::post('/pesanan/{order}/bayar', [OrderController::class, 'pay'])->name('orders.pay');
});

// Detail pesanan: customer pemilik atau staf
Route::get('/pesanan/{order}', [OrderController::class, 'show'])->middleware('auth')->name('orders.show');

// Profil (semua pengguna login)
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
});

// ---------- Panel staf ----------
Route::middleware(['auth', 'role:admin,kasir,owner'])->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', Panel\DashboardController::class)->name('dashboard');

    // Admin + Kasir: pesanan & transaksi offline
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/pesanan', [Panel\OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order}', [Panel\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/pesanan/{order}/status', [Panel\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/pesanan/{order}/lunas', [Panel\OrderController::class, 'markPaid'])->name('orders.paid');

        Route::get('/kasir', [Panel\PosController::class, 'index'])->name('pos');
        Route::post('/kasir', [Panel\PosController::class, 'store'])->name('pos.store');
        Route::get('/kasir/struk/{order}', [Panel\PosController::class, 'receipt'])->name('pos.receipt');
        Route::post('/kasir/batal/{order}', [Panel\PosController::class, 'void'])->name('pos.void');
    });

    // Admin: master data
    Route::middleware('role:admin')->group(function () {
        Route::resource('produk', Panel\ProductController::class)
            ->except('show')->parameters(['produk' => 'product'])->names('products');
        Route::patch('/produk/{product}/stok', [Panel\ProductController::class, 'updateStock'])->name('products.stock');

        Route::resource('kategori', Panel\CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['kategori' => 'category'])->names('categories');

        Route::resource('promo', Panel\PromoController::class)
            ->except('show')->parameters(['promo' => 'promo'])->names('promos');
    });

    // Owner + Admin: laporan & grafik
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/laporan', [Panel\ReportController::class, 'index'])->name('reports');
        Route::get('/laporan/cetak', [Panel\ReportController::class, 'print'])->name('reports.print');
        Route::get('/laporan/csv', [Panel\ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/grafik', [Panel\ReportController::class, 'chart'])->name('chart');
    });
});
