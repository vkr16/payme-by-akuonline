<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstantQrController;
use App\Http\Controllers\NameCheckController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PoolController;
use Illuminate\Support\Facades\Route;

// Public Guest & Landing Routes
Route::get('/', function () {
    return view('landing');
})->name('home');

Route::view('/privasi', 'privacy')->name('privacy');

// Internal style reference with sample data, never exposed in production.
if (! app()->isProduction()) {
    Route::view('/design-guide', 'design-guide')->name('design.guide');
}

Route::post('/name-check', NameCheckController::class)->name('name.check')->middleware('throttle:30,1');

// Public Bill & Payment Interaction Routes
Route::get('/b/{slug}', [BillController::class, 'show'])->name('bills.show');
Route::post('/b/{slug}/calculate', [BillController::class, 'calculateSelection'])->name('bills.calculate');
Route::post('/b/{slug}/claim', [BillController::class, 'claimPayment'])->name('bills.claim');

// Public Pool (Kumpul Dana) Routes
Route::get('/p/{slug}', [PoolController::class, 'show'])->name('pools.show');
Route::post('/p/{slug}/calculate', [PoolController::class, 'calculate'])->name('pools.calculate')->middleware('throttle:60,1');
Route::post('/p/{slug}/contribute', [PoolController::class, 'contribute'])->name('pools.contribute')->middleware('throttle:20,1');

// Guest Only Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    // Lupa Kata Sandi
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:10,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');
});

// Authenticated Host Routes
Route::middleware(['auth', 'verified.new'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi Email
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Akun
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');

    // Ubah Kata Sandi
    Route::put('/account/name', [ProfileController::class, 'updateName'])->name('account.name.update')->middleware('throttle:20,1');
    Route::put('/account/email', [ProfileController::class, 'updateEmail'])->name('account.email.update')->middleware('throttle:10,1');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update')->middleware('throttle:10,1');

    // Buat & Kelola Tagihan Patungan
    Route::get('/bills/create', [BillController::class, 'create'])->name('bills.create');
    Route::post('/bills', [BillController::class, 'store'])->name('bills.store');
    Route::post('/bills/parse-receipt', [BillController::class, 'parseReceipt'])->name('bills.parse_receipt');
    Route::delete('/bills/{id}', [BillController::class, 'destroy'])->name('bills.destroy');

    // Host Approval / Confirmation for Claims
    Route::post('/b/{slug}/claims/batch-confirm', [BillController::class, 'batchConfirmClaims'])->name('bills.claims.batch_confirm');
    Route::post('/b/{slug}/claims/{claimId}/confirm', [BillController::class, 'confirmClaim'])->name('bills.claims.confirm');
    Route::delete('/b/{slug}/claims/{claimId}/reject', [BillController::class, 'rejectClaim'])->name('bills.claims.reject');

    // Kumpul Dana (Pool) - host
    Route::get('/pools/create', [PoolController::class, 'create'])->name('pools.create');
    Route::post('/pools', [PoolController::class, 'store'])->name('pools.store');
    Route::delete('/pools/{id}', [PoolController::class, 'destroy'])->name('pools.destroy');
    Route::post('/p/{slug}/close', [PoolController::class, 'close'])->name('pools.close');
    Route::post('/p/{slug}/contributions/batch-confirm', [PoolController::class, 'batchConfirm'])->name('pools.contributions.batch_confirm');
    Route::post('/p/{slug}/contributions/{id}/confirm', [PoolController::class, 'confirm'])->name('pools.contributions.confirm');
    Route::post('/p/{slug}/contributions/{id}/unconfirm', [PoolController::class, 'unconfirm'])->name('pools.contributions.unconfirm');
    Route::delete('/p/{slug}/contributions/{id}/reject', [PoolController::class, 'reject'])->name('pools.contributions.reject');

    // Manajemen Metode Pembayaran (QRIS & Rekening Bank)
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment_methods.index');
    Route::post('/payment-methods/banks', [PaymentMethodController::class, 'storeBank'])->name('payment_methods.banks.store');
    Route::put('/payment-methods/banks/{id}', [PaymentMethodController::class, 'updateBank'])->name('payment_methods.banks.update');
    Route::delete('/payment-methods/banks/{id}', [PaymentMethodController::class, 'destroyBank'])->name('payment_methods.banks.destroy');
    Route::post('/payment-methods/banks/{id}/default', [PaymentMethodController::class, 'setDefaultBank'])->name('payment_methods.banks.set_default');

    Route::post('/payment-methods/qris', [PaymentMethodController::class, 'storeQris'])->name('payment_methods.qris.store');
    Route::put('/payment-methods/qris/{id}', [PaymentMethodController::class, 'updateQris'])->name('payment_methods.qris.update');
    Route::delete('/payment-methods/qris/{id}', [PaymentMethodController::class, 'destroyQris'])->name('payment_methods.qris.destroy');
    Route::post('/payment-methods/qris/{id}/default', [PaymentMethodController::class, 'setDefaultQris'])->name('payment_methods.qris.set_default');

    // QR Instant (Generate QRIS Dinamis Instan)
    Route::get('/qr-instant', [InstantQrController::class, 'index'])->name('instant_qr.index');
    Route::post('/qr-instant/generate', [InstantQrController::class, 'generate'])->name('instant_qr.generate');
});

// Administrator Dashboard Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // User management
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle_active');
    Route::post('/users/{user}/reset-link', [UserManagementController::class, 'sendResetLink'])->name('users.reset_link');
    Route::put('/users/{user}/password', [UserManagementController::class, 'setPassword'])->name('users.password');
    Route::post('/users/{user}/verify-email', [UserManagementController::class, 'verifyEmail'])->name('users.verify_email');
    Route::post('/users/{user}/resend-verification', [UserManagementController::class, 'resendVerification'])->name('users.resend_verification');
});

Route::redirect('/instant-qr', '/qr-instant');
