<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\AuthVerificationController;
use App\Http\Controllers\ClientAuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\OrderManager;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\PromotionManager;
use App\Livewire\Admin\SettingsManager;
use App\Livewire\CartManager;
use App\Livewire\CatalogBrowser;
use App\Livewire\ProductDetail;
use Illuminate\Support\Facades\Route;

// Parcours public
Route::get('/', CatalogBrowser::class)->name('home');
Route::get('/categorie/{slug}', CatalogBrowser::class)->name('category.show');
Route::get('/produit/{slug}', ProductDetail::class)->name('product.show');

// Panier : utilisateur connecté, e-mail vérifié et numéro WhatsApp renseigné
Route::get('/panier', CartManager::class)
    ->middleware(['auth', 'verified', 'phone.required'])
    ->name('cart.index');

// Authentification client (invités)
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [ClientAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [ClientAuthController::class, 'login'])->name('login.submit');

    Route::get('/inscription', [ClientAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/inscription', [ClientAuthController::class, 'register'])->name('register.submit');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});
Route::middleware('auth')->group(function () {
    // ... tes routes existantes (verification.notice, etc.)

    Route::post('/email/verify-code', [AuthVerificationController::class, 'verifyCode'])
        ->middleware('throttle:10,1')
        ->name('verification.code.verify');

    Route::post('/email/resend-code', [AuthVerificationController::class, 'resendCode'])
        ->middleware('throttle:6,1')
        ->name('verification.code.resend');
});
Route::get('/hero-slides', \App\Livewire\Admin\HeroSlidesManager::class)->name('admin.hero-slides');


// Utilisateurs connectés : déconnexion, vérification e-mail, WhatsApp et gestion du compte
Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [ClientAuthController::class, 'logout'])->name('logout');

    // Vérification e-mail
    Route::get('/email/verify', [AuthVerificationController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthVerificationController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [AuthVerificationController::class, 'resendEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Numéro WhatsApp obligatoire (notamment après Google OAuth)
    Route::get('/completer-whatsapp', [AuthVerificationController::class, 'showPhoneForm'])->name('phone.complete');
    Route::post('/completer-whatsapp', [AuthVerificationController::class, 'savePhone'])->name('phone.save');

    // Espace profil / suppression de compte client
    Route::middleware(['verified', 'phone.required'])->group(function () {
        Route::get('/mon-compte', [AccountController::class, 'edit'])->name('account.edit');
        Route::delete('/mon-compte', [AccountController::class, 'destroy'])->name('account.destroy');
    });
});

// Back-office admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('/categories', CategoryManager::class)->name('categories');
        Route::get('/produits', ProductManager::class)->name('products');
        Route::get('/promotions', PromotionManager::class)->name('promotions');
        Route::get('/parametres', SettingsManager::class)->name('settings');
        Route::get('/commandes', OrderManager::class)->name('orders');
    
    });
    Route::post('/email/verify-code', [AuthVerificationController::class, 'verifyCode'])
    ->middleware('throttle:10,1')
    ->name('verification.code.verify');

Route::post('/email/resend-code', [AuthVerificationController::class, 'resendCode'])
    ->middleware('throttle:6,1')
    ->name('verification.code.resend');

});
