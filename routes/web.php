<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Workshop;
use App\Http\Controllers\InvoiceShareController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Public invoice share link
Route::get('/invoice/{token}', [InvoiceShareController::class, 'show'])->name('invoice.public');
Route::get('/statement/{token}', [InvoiceShareController::class, 'customerStatement'])->name('customer.statement');

// Admin Routes
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::resource('workshops', Admin\WorkshopController::class);
    Route::post('/workshops/{workshop}/toggle-status', [Admin\WorkshopController::class, 'toggleStatus'])->name('workshops.toggle-status');
    Route::resource('subscriptions', Admin\SubscriptionController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/subscriptions/{subscription}/approve', [Admin\SubscriptionController::class, 'approve'])->name('subscriptions.approve');
    Route::resource('plans', Admin\SubscriptionPlanController::class)->except(['show']);
});

// Workshop Routes (with subscription check)
Route::middleware(['auth', 'verified', 'workshop', 'subscription', 'branch'])->prefix('workshop')->name('workshop.')->group(function () {
    Route::get('/dashboard', [Workshop\DashboardController::class, 'index'])->name('dashboard');
    Route::resource('customers', Workshop\CustomerController::class);
    Route::resource('products', Workshop\ProductController::class);
    Route::resource('invoices', Workshop\InvoiceController::class)->except(['edit', 'update', 'show']);
    Route::post('/payments', [Workshop\PaymentController::class, 'store'])->name('payments.store');
    Route::post('/products/{product}/add-stock', [Workshop\ProductController::class, 'addStock'])->name('products.add-stock');

    // Branch routes
    Route::get('/branches', [Workshop\BranchController::class, 'index'])->name('branches.index');
    Route::post('/branches', [Workshop\BranchController::class, 'store'])->name('branches.store');
    Route::post('/branches/switch', [Workshop\BranchController::class, 'switch'])->name('branches.switch');
    Route::put('/branches/{branch}', [Workshop\BranchController::class, 'update'])->name('branches.update');
    Route::delete('/branches/{branch}', [Workshop\BranchController::class, 'destroy'])->name('branches.destroy');
});

// Workshop Subscription Routes (without subscription check - so expired users can renew)
Route::middleware(['auth', 'verified', 'workshop'])->prefix('workshop')->name('workshop.')->group(function () {
    Route::get('/subscription', [Workshop\SubscriptionController::class, 'index'])->name('subscription.index');
    Route::get('/subscription/renew', [Workshop\SubscriptionController::class, 'renew'])->name('subscription.renew');
    Route::post('/subscription/pay', [Workshop\SubscriptionController::class, 'pay'])->name('subscription.pay');
});

// Profile Routes (for all authenticated users)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
