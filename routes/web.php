<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/c/{category}', [CategoryController::class, 'show'])->name('category');
Route::get('/p/{product}', [ProductController::class, 'show'])->name('product');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/info/{page}', [PageController::class, 'show'])->name('page');
Route::get('/recherche', [SearchController::class, 'index'])->name('search');

Route::get('/panier', [CartController::class, 'index'])->name('cart');
Route::post('/panier/ajouter', [CartController::class, 'add'])->name('cart.add');
Route::post('/panier/quantite', [CartController::class, 'update'])->name('cart.update');
Route::post('/panier/retirer', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/commande', [CheckoutController::class, 'create'])->name('checkout');
Route::post('/commande', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/commande/confirmation', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');
Route::post('/commande/confirmation', [CheckoutController::class, 'lookup'])->name('checkout.lookup');
Route::get('/commande/paiement', [CheckoutController::class, 'paymentForm'])->name('checkout.payment');
Route::get('/commande/paypal/retour', [CheckoutController::class, 'paypalReturn'])->name('checkout.paypal');
Route::post('/commande/redsys/notification', [CheckoutController::class, 'redsysNotify'])->name('checkout.redsys');
Route::get('/commande/suivi', [TrackingController::class, 'create'])->name('tracking');
Route::post('/commande/suivi', [TrackingController::class, 'show'])->name('tracking.show');

Route::get('/favoris', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/favoris', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
Route::get('/comparer', [CompareController::class, 'index'])->name('compare');
Route::post('/comparer', [CompareController::class, 'toggle'])->name('compare.toggle');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

Route::middleware('guest')->group(function () {
    Route::get('/compte/connexion', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/compte/connexion', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/compte/inscription', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/compte/inscription', [AuthController::class, 'register']);
    Route::get('/compte/mot-de-passe', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/compte/mot-de-passe', [AuthController::class, 'forgot'])->name('password.email');
});
Route::post('/compte/deconnexion', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/compte', [AccountController::class, 'index'])->name('account');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('connexion', [AdminAuthController::class, 'create'])->name('login');
        Route::post('connexion', [AdminAuthController::class, 'store'])->middleware('throttle:10,1');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('produits', AdminProductController::class)
            ->parameters(['produits' => 'product'])
            ->except(['show'])
            ->names('products');
        Route::resource('categories', AdminCategoryController::class)
            ->parameters(['categories' => 'category'])
            ->except(['show'])
            ->names('categories');
        Route::get('commandes', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('commandes/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('commandes/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::resource('articles', AdminPostController::class)
            ->parameters(['articles' => 'post'])
            ->except(['show'])
            ->names('posts');
        Route::get('messages', [MessageController::class, 'index'])->name('messages');
    });
});
