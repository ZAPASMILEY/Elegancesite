<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\ClientAuthController;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\OrderManager;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\SettingsManager;
use App\Livewire\CartManager;
use App\Livewire\CatalogBrowser;
use App\Livewire\ProductDetail;
use Illuminate\Support\Facades\Route;

// Parcours public
Route::get('/', CatalogBrowser::class)->name('home');
Route::get('/categorie/{slug}', CatalogBrowser::class)->name('category.show');
Route::get('/produit/{slug}', ProductDetail::class)->name('product.show');
Route::get('/panier', CartManager::class)->name('cart.index');

// Authentification client (e-mail ou téléphone)
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [ClientAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [ClientAuthController::class, 'login'])->name('login.submit');
    Route::get('/inscription', [ClientAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/inscription', [ClientAuthController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('register.submit');
});

Route::post('/deconnexion', [ClientAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/email/verify', [ClientAuthController::class, 'verificationNotice'])
    ->middleware('auth')
    ->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [ClientAuthController::class, 'verifyEmail'])
    ->middleware(['auth', 'signed'])
    ->name('verification.verify');
Route::post('/email/verification-notification', [ClientAuthController::class, 'resendVerificationEmail'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

// Back-office admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('/categories', CategoryManager::class)->name('categories');
        Route::get('/produits', ProductManager::class)->name('products');
        Route::get('/parametres', SettingsManager::class)->name('settings');
        Route::get('/commandes', OrderManager::class)->name('orders');
    });
});
