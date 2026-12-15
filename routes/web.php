<?php

use App\Http\Controllers\Admin\BrandingController;
use App\Http\Controllers\Admin\ChatbotSettingsController;
use App\Http\Controllers\Admin\CriteriaController;
use App\Http\Controllers\Admin\MenuScoreController;
use App\Http\Controllers\Admin\RecommendationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewSubmissionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\MenuReviewController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\OwnerController as SuperAdminOwnerController;
use App\Http\Controllers\SuperAdmin\RestaurantController as SuperAdminRestaurantController;
use App\Http\Controllers\TableQrController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Landing page of the Selera platform; restaurants live under /r/{slug}.
Route::get('/', [PlatformController::class, 'landing'])->name('home');

// ── Customer-facing routes ───────────────────────────────────────────────────
// restaurant.open: a deactivated restaurant shows a notice instead.
Route::middleware('restaurant.open')->group(function () {
    // ── Public restaurant pages ──────────────────────────────────────────────────
    // ResolveRestaurant sets the tenant from the slug.
    Route::prefix('r/{restaurant:slug}')->name('restaurant.')->group(function () {
        Route::get('/', [RestaurantController::class, 'show'])->name('show');
    });

    // ── QR Table Entry ────────────────────────────────────────────────────────────
    // Rate-limited to 30/min per IP to prevent token enumeration.
    // Token validated + session regenerated inside the controller.
    // Table ID is NEVER exposed in the URL – only stored server-side in session.
    Route::get('/order/{qr_token}', [TableQrController::class, 'enter'])
        ->name('order.enter')
        ->middleware(['throttle:qr-scan'])
        ->where('qr_token', '[A-Za-z0-9]{32,64}'); // route-level pre-validation

    // ── Cart routes ───────────────────────────────────────────────────────────────
    // table.session middleware: ensures a QR scan established a table context first.
    Route::middleware(['table.session', 'throttle:cart'])->group(function () {
        Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
        Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
        Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
        Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
    });

    // ── Order routes ──────────────────────────────────────────────────────────────
    Route::post('/order', [OrderController::class, 'store'])
        ->name('order.store')
        ->middleware('table.session');

    // Order pages show customer data: only the table session that placed the order
    // may open them (order.owner), and URLs use the random public_id.
    Route::middleware('order.owner')->group(function () {
        Route::get('/order/{order:public_id}/success', [OrderController::class, 'success'])
            ->name('order.success')
            ->whereUuid('order');

        // Post-order menu evaluation questionnaire
        Route::get('/orders/{order:public_id}/review', [MenuReviewController::class, 'create'])
            ->name('orders.review.show')
            ->whereUuid('order');
        Route::post('/orders/{order:public_id}/review', [MenuReviewController::class, 'store'])
            ->name('orders.review.store')
            ->whereUuid('order');
    });

    // ── Chatbot "Asisten" ─────────────────────────────────────────────────────────
    // Only with a table session; limited per table and per restaurant quota.
    Route::post('/chatbot/message', [ChatbotController::class, 'send'])
        ->name('chatbot.send')
        ->middleware(['table.session', 'throttle:chatbot']);
    // Only clears the session history: does not count against the chat quota.
    Route::post('/chatbot/reset', [ChatbotController::class, 'reset'])
        ->name('chatbot.reset')
        ->middleware('table.session');

    // Voucher apply (customer-facing)
    Route::post('/voucher/apply', [VoucherController::class, 'apply'])
        ->name('voucher.apply')
        ->middleware('table.session');
});

// ── Admin auth routes ──────────────────────────────────────────────────────────
Route::get('/admin', [AdminController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login'])->name('admin.login.post')
    ->middleware('guest');

// ── Super admin panel ─────────────────────────────────────────────────────────
// No restaurant is ever deleted from here: its data goes with cascadeOnDelete.
Route::middleware(['admin.auth', 'superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', SuperAdminDashboardController::class)->name('dashboard');

    Route::prefix('restaurants')->name('restaurants.')->group(function () {
        Route::get('/', [SuperAdminRestaurantController::class, 'index'])->name('index');
        Route::get('/create', [SuperAdminRestaurantController::class, 'create'])->name('create');
        Route::post('/', [SuperAdminRestaurantController::class, 'store'])->name('store');
        Route::get('/{restaurant}', [SuperAdminRestaurantController::class, 'show'])->name('show')->whereNumber('restaurant');
        Route::put('/{restaurant}', [SuperAdminRestaurantController::class, 'update'])->name('update');
        Route::put('/{restaurant}/branding', [SuperAdminRestaurantController::class, 'updateBranding'])->name('branding');
        Route::patch('/{restaurant}/status', [SuperAdminRestaurantController::class, 'updateStatus'])->name('status');
        Route::put('/{restaurant}/chatbot', [SuperAdminRestaurantController::class, 'updateChatbot'])->name('chatbot');
        Route::put('/{restaurant}/owner', [SuperAdminOwnerController::class, 'update'])->name('owner.update');
        Route::post('/{restaurant}/owner/reset-password', [SuperAdminOwnerController::class, 'resetPassword'])->name('owner.reset-password');
    });
});

// ── Admin protected routes ────────────────────────────────────────────────────
Route::middleware('admin.auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

    // Orders
    Route::get('/orders', [AdminController::class, 'ordersIndex'])->name('orders.index');
    Route::put('/orders/{order}/status', [AdminController::class, 'ordersUpdateStatus'])->name('orders.update-status');
    Route::get('/orders/{order}/print', [AdminController::class, 'ordersPrint'])->name('orders.print');

    // Own restaurant's settings page (branding + chat assistant), opened from
    // the account menu at the top right. Each section saves on its own route.
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/branding', [BrandingController::class, 'update'])->name('branding.update');
    Route::put('/chatbot', [ChatbotSettingsController::class, 'update'])->name('chatbot.update');
    // The page used to be /admin/branding: keep old links working.
    Route::get('/branding', fn () => to_route('admin.settings.edit'))->name('branding.legacy');

    // Master Category
    Route::get('/categories', [AdminController::class, 'categoriesIndex'])->name('categories.index');
    Route::post('/categories', [AdminController::class, 'categoriesStore'])->name('categories.store');
    Route::put('/categories/{category}', [AdminController::class, 'categoriesUpdate'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminController::class, 'categoriesDestroy'])->name('categories.destroy');

    // Master Menu
    Route::get('/menus', [AdminController::class, 'menusIndex'])->name('menus.index');
    Route::post('/menus', [AdminController::class, 'menusStore'])->name('menus.store');
    Route::put('/menus/{menu}', [AdminController::class, 'menusUpdate'])->name('menus.update');
    Route::delete('/menus/{menu}', [AdminController::class, 'menusDestroy'])->name('menus.destroy');

    // Voucher Master
    Route::get('/vouchers', [AdminController::class, 'vouchersIndex'])->name('vouchers.index');
    Route::post('/vouchers', [AdminController::class, 'vouchersStore'])->name('vouchers.store');
    Route::put('/vouchers/{voucher}', [AdminController::class, 'vouchersUpdate'])->name('vouchers.update');
    Route::delete('/vouchers/{voucher}', [AdminController::class, 'vouchersDestroy'])->name('vouchers.destroy');

    // ── Menu recommendation engine ────────────────────────────────────────────
    Route::prefix('criteria')->name('criteria.')->group(function () {
        Route::get('/', [CriteriaController::class, 'index'])->name('index');
        Route::post('/', [CriteriaController::class, 'store'])->name('store');
        Route::put('/{criterion}', [CriteriaController::class, 'update'])->name('update');
        Route::delete('/{criterion}', [CriteriaController::class, 'destroy'])->name('destroy');
    });

    Route::get('/menu-scores', [MenuScoreController::class, 'index'])->name('menu-scores.index');

    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');

    Route::get('/review-submissions', [ReviewSubmissionController::class, 'index'])->name('review-submissions.index');

    // ── Reports ───────────────────────────────────────────────────────────────
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/data', [ReportController::class, 'data'])->name('reports.data');
    Route::get('/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');
    Route::get('/reports/transactions', [ReportController::class, 'transactions'])->name('reports.transactions');

    // ── Table / QR management ─────────────────────────────────────────────────
    Route::prefix('tables')->name('tables.')->group(function () {
        Route::get('/', [TableController::class, 'index'])->name('index');
        Route::post('/', [TableController::class, 'store'])->name('store');
        Route::put('/{table}', [TableController::class, 'update'])->name('update');
        Route::delete('/{table}', [TableController::class, 'destroy'])->name('destroy');

        // Bonus: regenerate QR token + re-issue file
        Route::post('/{table}/regenerate-qr', [TableController::class, 'regenerateQr'])->name('regenerate-qr');
        // Bonus: download SVG for printing
        Route::get('/{table}/download-qr', [TableController::class, 'downloadQr'])->name('download-qr');
        // Bonus: inline SVG (for print-page embed)
        Route::get('/{table}/inline-svg', [TableController::class, 'inlineSvg'])->name('inline-svg');
    });
});
