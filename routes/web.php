<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminNetworkServiceController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminResultCheckerPinsController;
use App\Http\Controllers\AdminResultCheckerPricingTierController;
use App\Http\Controllers\AdminTransactionController;
use App\Http\Controllers\AdminVendorController;
use App\Http\Controllers\AdminWalletTopupController;
use App\Http\Controllers\AdminWithdrawalController;
use App\Http\Controllers\AfaRegistrationController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ResultCheckerCheckoutController;
use App\Http\Controllers\ResultCheckerPaymentCallbackController;
use App\Http\Controllers\ResultCheckerStatusController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\VendorAfaController;
use App\Http\Controllers\VendorAuthController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorDashboardController;
use App\Http\Controllers\VendorFulfillmentController;
use App\Http\Controllers\VendorQuickBuyController;
use App\Http\Controllers\VendorRequestController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Admin login routes - moved to consolidated section below

// Secure cache clear route (use a secret key to prevent abuse)
Route::get('/clear-cache/{secret}', function ($secret) {
    if ($secret !== 'xtra4u-2025-clear') {
        abort(404);
    }

    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');

    return response()->json([
        'success' => true,
        'message' => 'All caches cleared successfully!',
        'timestamp' => now()->toDateTimeString(),
    ]);
})->name('cache.clear');

// Storage symlink creation (run once on production server)
Route::get('/storage-link/{secret}', function ($secret) {
    if ($secret !== 'xtra4u-2025-clear') {
        abort(404);
    }

    // Check if symlink already exists
    $publicStorage = public_path('storage');
    $targetPath = storage_path('app/public');

    if (file_exists($publicStorage)) {
        // Check if it's a valid symlink
        if (is_link($publicStorage)) {
            return response()->json([
                'success' => true,
                'message' => 'Storage symlink already exists and is valid.',
                'link' => $publicStorage,
                'target' => readlink($publicStorage),
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'A file/folder named "storage" exists in public folder. Delete it first.',
                'path' => $publicStorage,
            ]);
        }
    }

    // Try to create symlink
    try {
        Artisan::call('storage:link');

        return response()->json([
            'success' => true,
            'message' => 'Storage symlink created successfully!',
            'link' => $publicStorage,
            'target' => $targetPath,
        ]);
    } catch (\Exception $e) {
        // Manual symlink creation for shared hosting
        if (symlink($targetPath, $publicStorage)) {
            return response()->json([
                'success' => true,
                'message' => 'Storage symlink created manually!',
                'link' => $publicStorage,
                'target' => $targetPath,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to create symlink: '.$e->getMessage(),
            'manual_command' => "ln -s $targetPath $publicStorage",
        ]);
    }
})->name('storage.link');

// CSRF Token refresh endpoint (prevents 419 errors after idle time)
// Public + web middleware only (no auth/vendor/admin/custom groups)
Route::get('/csrf-token', function () {
    return response()
        ->json([
            // Preferred key (new)
            'csrfToken' => csrf_token(),
            // Backward-compatible key (legacy frontend code)
            'token' => csrf_token(),
        ])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Vary', 'Cookie');
})
    ->middleware('web')
    ->name('csrf.token');

// Order Status Checker Routes
Route::get('/order-status', [OrderStatusController::class, 'index'])->name('order.status');
Route::post('/order-status/check', [OrderStatusController::class, 'check'])->name('order.status.check');
Route::post('/order-status/poll', [OrderStatusController::class, 'poll'])->name('order.status.poll');

// AFA Registration Routes (Public)
Route::get('/store/{vendor:vendor_code}/afa', [AfaRegistrationController::class, 'show'])->name('afa.register');
// Phase 5: rate limiting was missing here (result-checkers.checkout and
// wallet top-up already had it — see their own routes). 20/min per IP
// mirrors result-checkers.checkout: generous enough for normal double-click/
// refresh retries (Phase 4's idempotency guard makes those cheap re-checks,
// never a second charge) while still bounding gateway-verification abuse
// from a single source.
Route::post('/afa/store/{vendor:vendor_code}', [AfaRegistrationController::class, 'store'])
    ->middleware('throttle:20,1,afa-store')
    ->name('afa.store');
Route::get('/afa/callback', [AfaRegistrationController::class, 'paymentCallback'])
    ->middleware('throttle:60,1,afa-callback')
    ->name('afa.callback');
Route::get('/afa/success/{reference}', [AfaRegistrationController::class, 'success'])->name('afa.success');
Route::post('/afa/check-status', [AfaRegistrationController::class, 'checkStatus'])->name('afa.check-status');
Route::post('/afa/verify', [AfaRegistrationController::class, 'verify'])->name('afa.verify');

Route::get('/', [StorefrontController::class, 'index'])->name('storefront.index');
Route::get('/about', [\App\Http\Controllers\CmsPageController::class, 'about'])->name('about');
Route::get('/privacy', [\App\Http\Controllers\CmsPageController::class, 'legal'])->defaults('slug', 'privacy')->name('privacy');
Route::get('/terms', [\App\Http\Controllers\CmsPageController::class, 'legal'])->defaults('slug', 'terms')->name('terms');

// Customer Assistant (M5.6): public, guest-accessible, read-only, stateless, mock-provider only, OFF by default. Two routes,
// nothing else: no history/conversation/order/payment endpoint exists. The feature flag middleware answers 404 while the
// customer AI surface is disabled; the rate limiter (shared cache) is keyed on IP, so rotating cookies does not help.
Route::middleware(\App\Http\Middleware\EnsureCustomerAssistantEnabled::class)->group(function () {
    Route::get('/assistant', [\App\Http\Controllers\CustomerAssistantController::class, 'show'])
        ->middleware('throttle:60,1,customer-assistant-page')->name('customer.assistant.show');
    Route::post('/assistant/messages', [\App\Http\Controllers\CustomerAssistantController::class, 'message'])
        ->middleware('throttle:customer-assistant')->name('customer.assistant.message');
});

// Public Marketplace alias (matches common capitalized URL)
Route::get('/Marketplace', fn () => redirect()->route('checkout.show'));

Route::get('/store/{vendor:vendor_code}', [StorefrontController::class, 'showVendorStore'])->name('storefront.vendor');

// Utility Bills (global platform service). The storefront vendor is the vendor in
// the URL path; direct XTRA4U purchases have none. No vendor id is ever read from a request body.
Route::get('/store/{vendor:vendor_code}/utility-bills', [\App\Http\Controllers\UtilityBillController::class, 'store'])->name('storefront.utility-bills');
Route::post('/store/{vendor:vendor_code}/utility-bills/lookup', [\App\Http\Controllers\UtilityBillController::class, 'lookupStore'])
    ->middleware('throttle:utility-lookup')->name('storefront.utility-bills.lookup');
Route::post('/store/{vendor:vendor_code}/utility-bills/checkout', [\App\Http\Controllers\UtilityBillController::class, 'checkoutStore'])
    ->middleware('throttle:20,1,utility-checkout')->name('storefront.utility-bills.checkout');
Route::post('/utility-bills/lookup', [\App\Http\Controllers\UtilityBillController::class, 'lookupDirect'])
    ->middleware('throttle:utility-lookup')->name('utility-bills.lookup');
Route::post('/utility-bills/checkout', [\App\Http\Controllers\UtilityBillController::class, 'checkoutDirect'])
    ->middleware('throttle:20,1,utility-checkout')->name('utility-bills.checkout');
Route::post('/utility-bills/payment/verify', [\App\Http\Controllers\UtilityBillController::class, 'verify'])
    ->middleware('throttle:60,1,utility-verify')->name('utility-bills.verify');
Route::get('/utility-bills/status/{token}', [\App\Http\Controllers\UtilityBillController::class, 'status'])
    ->middleware('throttle:60,1,utility-status')->name('utility-bills.status');
Route::get('/utility-bills/status/{token}/poll', [\App\Http\Controllers\UtilityBillController::class, 'poll'])
    ->middleware('throttle:60,1,utility-poll')->name('utility-bills.poll');

// Official XTRA4U service pages (homepage entry points). Each shows exactly
// one category, sourced from the vendor an admin has assigned to it — see
// App\Support\PlatformServiceVendor. Distinct from /store/{vendor_code},
// which is unaffected and still shows a vendor's full catalog.
Route::prefix('services')->name('services.')->group(function () {
    Route::get('data-bundles', [\App\Http\Controllers\PlatformServiceController::class, 'dataBundles'])->name('data-bundles');
    // Utility Bills is a global platform service (KiNG FLEXY), not a vendor product catalog.
    Route::get('utility-bills', [\App\Http\Controllers\UtilityBillController::class, 'direct'])->name('utility-bills');
    // Legacy URL (bookmarks, shared links, search results): permanent redirect,
    // preserving any query string such as payment callbacks.
    Route::get('ecg', fn () => redirect()->route('services.utility-bills', request()->query(), 301))->name('ecg');
    Route::get('shop', [\App\Http\Controllers\PlatformServiceController::class, 'shop'])->name('shop');
    Route::get('result-checkers', [\App\Http\Controllers\PlatformServiceController::class, 'resultCheckers'])->name('result-checkers');
    Route::get('afa-registration', [\App\Http\Controllers\PlatformServiceController::class, 'afaRegistration'])->name('afa-registration');
});

// Result Checker Routes - Customer Facing
// Vendor-agnostic entry point used by the main navigation and homepage; it
// resolves the flagship store at request time so the link never 404s when
// the configured vendor code is absent (local/staging databases).
Route::get('/results-checkers', [StorefrontController::class, 'resultCheckersEntry'])->name('result-checkers.entry');
Route::get('/store/{vendor:vendor_code}/result-checkers', [StorefrontController::class, 'showResultCheckers'])->name('storefront.result-checkers');
Route::post('/store/{vendor:vendor_code}/result-checkers/checkout', [ResultCheckerCheckoutController::class, 'initiateCheckout'])
    ->middleware('throttle:20,1,rc-checkout') // 20 checkout initiations per minute
    ->name('result-checkers.checkout');
Route::match(['GET', 'POST'], '/result-checkers/payment/callback/{order}', [ResultCheckerPaymentCallbackController::class, 'handle'])
    ->middleware('throttle:60,1,rc-callback')
    ->name('result-checkers.payment.callback');
Route::post('/result-checkers/payment/webhook', [ResultCheckerPaymentCallbackController::class, 'webhook'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:120,1,rc-webhook')
    ->name('result-checkers.payment.webhook');
// Delivery callbacks complete real orders, so they are throttled against
// brute-forcing provider references.
Route::post('/webhooks/gigshub', [\App\Http\Controllers\Webhooks\GigshubWebhookController::class, 'handle'])
    ->middleware('throttle:120,1,gigshub-webhook')
    ->name('api.webhooks.gigshub');
Route::post('/webhooks/gigshub/balance-low', [\App\Http\Controllers\Webhooks\GigshubLowBalanceWebhookController::class, 'handle'])
    ->middleware('throttle:30,1,gigshub-balance-low-webhook')
    ->name('webhooks.gigshub.balance-low');
Route::post('/webhooks/skdataplug', [\App\Http\Controllers\Webhooks\SkdataplugWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:120,1,skdataplug-webhook')
    ->name('api.webhooks.skdataplug');
Route::post('/webhooks/paystack', [\App\Http\Controllers\Webhooks\PaystackWebhookController::class, 'handle'])
    ->middleware('throttle:120,1,paystack-webhook')
    ->name('webhooks.paystack');

// Result Checker Status pages
// SECURITY: Add rate limiting to prevent enumeration/brute force attacks
Route::get('/results-checker/status', [ResultCheckerStatusController::class, 'index'])->name('result-checkers.status');
Route::post('/results-checker/status/check', [ResultCheckerStatusController::class, 'check'])
    ->middleware('throttle:10,1,rc-status-check') // 10 requests per minute
    ->name('result-checkers.status.check');
Route::get('/results-checker/status/{order}', [ResultCheckerStatusController::class, 'show'])
    ->middleware('throttle:10,1,rc-status-show') // 10 requests per minute
    ->name('result-checkers.status.show');

// Success/pending pages
Route::get('/result-checkers/success/{order}', function (\App\Models\ResultCheckerOrder $order) {
    $order->load('service', 'vendor');

    return view('result_checkers.success', compact('order'));
})->name('result-checkers.success');

Route::get('/result-checkers/pending-stock/{order}', function (\App\Models\ResultCheckerOrder $order) {
    $order->load('service', 'vendor');

    return view('result_checkers.pending_stock', compact('order'));
})->name('result-checkers.pending-stock');

Route::get('/vendor/request', [VendorController::class, 'showRequestForm'])->name('vendor.request.form');
Route::get('/vendor/request/create', [VendorRequestController::class, 'create'])->name('vendor.request.create');
Route::post('/vendor/request', [VendorRequestController::class, 'store'])->name('vendor.request.store');
Route::post('/vendor/request/submit', [VendorController::class, 'submitRequest'])->name('vendor.request.submit');
Route::get('/vendor/request/pending', [VendorController::class, 'requestPending'])->name('vendor.request.pending');
Route::get('/vendor/login', [VendorAuthController::class, 'showLoginForm'])->name('vendor.login.form');
Route::post('/vendor/login', [VendorAuthController::class, 'login'])->name('vendor.login');
Route::post('/vendor/logout', [VendorAuthController::class, 'logout'])->name('vendor.logout');

// Vendor Password Reset Routes
Route::get('/vendor/forgot-password', [VendorAuthController::class, 'showForgotPasswordForm'])->name('vendor.password.forgot');
Route::post('/vendor/forgot-password', [VendorAuthController::class, 'sendResetLink'])->name('vendor.password.email');
Route::get('/vendor/reset-password/{token}', [VendorAuthController::class, 'showResetPasswordForm'])->name('vendor.password.reset');
Route::post('/vendor/reset-password', [VendorAuthController::class, 'resetPassword'])->name('vendor.password.update');
Route::middleware(['vendor.approved'])
    ->prefix('vendor')
    ->name('vendor.')
    ->group(function () {
        Route::get('dashboard', [VendorDashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard/sales-stats', [VendorDashboardController::class, 'getFilteredSalesStats'])->name('dashboard.sales-stats');
        Route::resource('products', ProductController::class);

        Route::get('orders', [VendorDashboardController::class, 'orders'])
            ->name('orders.index');
        Route::get('orders/affiliate', [VendorDashboardController::class, 'affiliateOrders'])
            ->name('orders.affiliate');
        Route::patch('orders/{order}/status', [VendorDashboardController::class, 'updateOrderStatus'])
            ->name('orders.update-status');

        // Vendor Order Fulfillment (internal-only, additive)
        Route::get('fulfillment', [VendorFulfillmentController::class, 'index'])->name('fulfillment.index');
        // {network} allows slashes: network names are admin-defined free text (e.g. "AirtelTigo/AT").
        Route::get('fulfillment/download/{network}', [VendorFulfillmentController::class, 'download'])->name('fulfillment.download')->where('network', '.+');
        Route::post('fulfillment/complete/{network}', [VendorFulfillmentController::class, 'complete'])->name('fulfillment.complete')->where('network', '.+');
        Route::post('fulfillment/resend-failed-api', [VendorFulfillmentController::class, 'resendAllFailedApiOrders'])->name('fulfillment.resend-failed-api');

        Route::get('analytics', [VendorDashboardController::class, 'analytics'])
            ->name('analytics.index');

        // Learning Center: published, admin-managed YouTube tutorials (read-only for vendors).
        Route::get('tutorials', [\App\Http\Controllers\Vendor\TutorialController::class, 'index'])->name('tutorials.index');
        Route::get('tutorials/{tutorial}', [\App\Http\Controllers\Vendor\TutorialController::class, 'show'])->whereNumber('tutorial')->name('tutorials.show');

        // Vendor Assistant (M5.5): read-only, stateless, mock-provider only, off by default. Two routes, nothing else:
        // no history/conversation endpoint exists. The vendor is always the signed-in one (see AssistantController).
        Route::get('assistant', [\App\Http\Controllers\Vendor\AssistantController::class, 'show'])->name('assistant.show');
        Route::post('assistant/messages', [\App\Http\Controllers\Vendor\AssistantController::class, 'message'])
            ->middleware('throttle:vendor-assistant')->name('assistant.message');

        Route::get('affiliates', [VendorDashboardController::class, 'affiliates'])
            ->name('affiliates.index');
        Route::post('affiliates/join', [VendorDashboardController::class, 'joinAffiliate'])
            ->name('affiliates.join');

        // Reseller/Marketplace Routes
        Route::get('marketplace', [VendorDashboardController::class, 'marketplace'])
            ->name('marketplace.index');
        Route::post('marketplace/add', [VendorDashboardController::class, 'addResellerProduct'])
            ->name('marketplace.add');

        Route::get('reseller-products', [VendorDashboardController::class, 'myResellerProducts'])
            ->name('reseller.index');
        Route::patch('reseller-products/{id}', [VendorDashboardController::class, 'updateResellerProduct'])
            ->name('reseller.update');
        Route::delete('reseller-products/{id}', [VendorDashboardController::class, 'removeResellerProduct'])
            ->name('reseller.destroy');

        // Vendor Result Checker Routes
        Route::prefix('result-checkers')->name('result-checkers.')->group(function () {
            Route::get('/', [\App\Http\Controllers\VendorResultCheckerSettingsController::class, 'index'])
                ->name('index');
            Route::post('/', [\App\Http\Controllers\VendorResultCheckerSettingsController::class, 'update'])
                ->name('update');
            Route::get('orders', [\App\Http\Controllers\VendorResultCheckerOrdersController::class, 'index'])
                ->name('orders.index');
        });

        Route::get('transactions', fn () => redirect()->route('vendor.dashboard'))
            ->name('transactions.index');

        // Vendor wallet/withdrawal routes. Path changed to 'wallet' for clarity
        // Route names are preserved for backwards compatibility.
        Route::get('wallet', [VendorDashboardController::class, 'withdrawals'])
            ->name('withdrawals.index');
        Route::post('wallet/name-query', [VendorDashboardController::class, 'lookupWithdrawalAccountName'])
            ->name('withdrawals.name-query');
        Route::post('wallet', [VendorDashboardController::class, 'requestWithdrawal'])
            ->name('withdrawals.store');

        // Notification Routes
        Route::get('notifications', [VendorDashboardController::class, 'notifications'])
            ->name('notifications.index');
        Route::post('notifications/{notification}/read', [VendorDashboardController::class, 'markNotificationRead'])
            ->name('notifications.read');
        Route::post('notifications/read-all', [VendorDashboardController::class, 'markAllNotificationsRead'])
            ->name('notifications.read-all');
        Route::get('notifications/unread-count', [VendorDashboardController::class, 'unreadNotificationsCount'])
            ->name('notifications.unread-count');

        // AFA Registration Management Routes
        Route::get('afa', [VendorAfaController::class, 'index'])->name('afa.index');
        Route::get('afa/settings', [VendorAfaController::class, 'settings'])->name('afa.settings');
        Route::put('afa/settings', [VendorAfaController::class, 'updateSettings'])->name('afa.update-settings');
        Route::delete('afa/reseller', [VendorAfaController::class, 'disableReseller'])->name('afa.disable-reseller');
        Route::get('afa/stats', [VendorAfaController::class, 'stats'])->name('afa.stats');
        Route::get('afa/{registration}', [VendorAfaController::class, 'show'])->name('afa.show');
        Route::patch('afa/{registration}/status', [VendorAfaController::class, 'updateStatus'])->name('afa.update-status');
        Route::post('afa/bulk-update', [VendorAfaController::class, 'bulkUpdate'])->name('afa.bulk-update');
        Route::get('afa/{registration}/status-api', [VendorAfaController::class, 'getStatus'])->name('afa.get-status');

        // Vendor Settings Routes
        Route::get('settings', [VendorDashboardController::class, 'settings'])->name('settings.index');
        Route::put('settings', [VendorDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::put('settings/password', [VendorDashboardController::class, 'updatePassword'])->name('settings.password');

        // Vendor External Fulfillment Settings
        Route::get('settings/external-fulfillment', [\App\Http\Controllers\Vendor\ExternalFulfillmentSettingsController::class, 'index'])
            ->name('settings.external-fulfillment');
        Route::put('settings/external-fulfillment', [\App\Http\Controllers\Vendor\ExternalFulfillmentSettingsController::class, 'update'])
            ->name('settings.external-fulfillment.update');
        Route::post('settings/external-fulfillment/test-xpres', [\App\Http\Controllers\Vendor\ExternalFulfillmentSettingsController::class, 'testXpresConnection'])
            ->name('settings.external-fulfillment.test-xpres');
        Route::get('external-services', [\App\Http\Controllers\Vendor\ExternalServicesController::class, 'index'])
            ->name('external-services.index');

        // Vendor wallet top-up and ledger
        Route::post('wallet/topup', [\App\Http\Controllers\VendorWalletController::class, 'initiateTopup'])
            ->middleware('throttle:20,1,wallet-topup')
            ->name('wallet.topup');
        // Polling endpoint for client-side verification of inline top-ups
        Route::get('wallet/topup/status/{reference}', [\App\Http\Controllers\VendorWalletController::class, 'topupStatus'])
            ->middleware('throttle:60,1,wallet-topup-status')
            ->name('wallet.topup.status');
        // Wallet ledger endpoint (no vendor_id parameter - uses authenticated context only)
        Route::get('wallet/ledger', [\App\Http\Controllers\VendorWalletController::class, 'ledger'])
            ->name('wallet.ledger');
        // Lightweight balance endpoint (used by quick-buy UI polling)
        Route::get('wallet/balance', [\App\Http\Controllers\VendorWalletController::class, 'balance'])
            ->name('wallet.balance');

        // Vendor USSD subscription. The gateway callback is public and lives
        // outside this group as `vendor.ussd.subscription.callback`.
        Route::get('ussd/subscription', [\App\Http\Controllers\Vendor\UssdSubscriptionController::class, 'index'])
            ->name('ussd.subscription.index');
        // NOTE: inline `throttle` keys by user/IP only — the route is not part
        // of the key — so each route needs its own prefix (3rd parameter) or
        // they all drain one shared bucket. Without prefixes, the 3s status
        // polling exhausted the callback's 10/min allowance and the gateway's
        // iframe redirect landed on a 429 page.
        Route::post('ussd/subscription/purchase', [\App\Http\Controllers\Vendor\UssdSubscriptionController::class, 'purchase'])
            ->middleware('throttle:10,1,ussd-purchase')
            ->name('ussd.subscription.purchase');
        // Polling endpoint for client-side verification of inline (MoMo) purchases.
        Route::get('ussd/subscription/status/{reference}', [\App\Http\Controllers\Vendor\UssdSubscriptionController::class, 'status'])
            ->middleware('throttle:60,1,ussd-status')
            ->name('ussd.subscription.status');

        // Vendor Quick Buy (dashboard shortcut)
        // Utility Bill sales (read-only; the service and commission are admin-owned).
        Route::get('utility-bills', [\App\Http\Controllers\Vendor\UtilityBillSalesController::class, 'index'])->name('utility-bills.index');
        Route::get('utility-bills/{publicRef}', [\App\Http\Controllers\Vendor\UtilityBillSalesController::class, 'show'])
            ->where('publicRef', '[A-Za-z0-9]{6,24}')->name('utility-bills.show');

        Route::get('quick-buy', [VendorQuickBuyController::class, 'show'])->name('quick-buy.show');
        Route::post('quick-buy', [VendorQuickBuyController::class, 'store'])->name('quick-buy.store');

        // Support chat (vendor <-> admin). Conversations/attachments are looked up
        // scoped to the authenticated vendor inside the controller.
        Route::prefix('support')->name('support.')->group(function () {
            $c = \App\Http\Controllers\Vendor\SupportController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::get('new', [$c, 'create'])->name('new');
            Route::post('/', [$c, 'store'])->middleware('throttle:20,1,support-start')->name('store');
            Route::get('unread-count', [$c, 'unreadCount'])->middleware('throttle:120,1,support-unread')->name('unread');
            Route::get('related-options', [$c, 'relatedOptions'])->middleware('throttle:60,1,support-related')->name('related');
            Route::get('attachments/{attachmentId}', [$c, 'attachment'])->whereNumber('attachmentId')->name('attachments.show');
            Route::get('{conversationId}', [$c, 'show'])->whereNumber('conversationId')->name('show');
            Route::get('{conversationId}/messages', [$c, 'messages'])->whereNumber('conversationId')
                ->middleware('throttle:120,1,support-poll')->name('messages');
            Route::post('{conversationId}/messages', [$c, 'send'])->whereNumber('conversationId')
                ->middleware('throttle:60,1,support-send')->name('send');
            Route::post('{conversationId}/read', [$c, 'markRead'])->whereNumber('conversationId')->name('read');
        });

        // NOTE: the actual payment gateway callback for top-ups should be public
        // and not require vendor authentication. The topup callback route is
        // defined outside the `vendor.approved` group below as `vendor.wallet.topup.callback`.
    });
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
// Phase 5: see the afa.store route above for the rate-limit rationale.
Route::post('/checkout', [CheckoutController::class, 'process'])
    ->middleware('throttle:20,1,checkout-process')
    ->name('checkout.process');
Route::post('/checkout/verify', [CheckoutController::class, 'verify'])->name('checkout.verify');
// Public wallet top-up callback (payment gateway will call/redirect here)
Route::match(['GET', 'POST'], '/vendor/wallet/topup/callback/{reference}', [\App\Http\Controllers\VendorWalletController::class, 'topupCallback'])
    ->middleware('throttle:10,1,wallet-topup-callback')
    ->name('vendor.wallet.topup.callback');

// Public USSD subscription callback. Must sit outside `vendor.approved`: the
// payment gateway redirects here without the vendor's session. It only ever
// re-verifies the reference against the gateway before activating.
Route::match(['GET', 'POST'], '/vendor/ussd/subscription/callback/{reference}', [\App\Http\Controllers\Vendor\UssdSubscriptionController::class, 'callback'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:10,1,ussd-callback')
    ->name('vendor.ussd.subscription.callback');
// Backwards-compatibility: preserve existing external bookmarks and old links.
// Requests to the old path `/vendor/withdrawals` are permanently redirected
// to `/vendor/wallet`. We keep route names unchanged so internal `route(...)`
// calls and emails continue to work.
Route::permanentRedirect('/vendor/withdrawals', '/vendor/wallet');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/receipt/{order}', [CheckoutController::class, 'receipt'])->name('checkout.receipt');
// Serve legacy browser requests for /favicon.ico using the existing 32x32 PNG.
// This avoids 404 noise when browsers automatically request /favicon.ico.
Route::get('/favicon.ico', function () {
    return response()->file(public_path('favicon-32x32.png'));
})->name('favicon');
Route::middleware('prune.purchase.tokens')->group(function () {
    // Phase 5: see the afa.store route above for the rate-limit rationale.
    // VendorQuickBuyController reuses PurchaseController::store() via a
    // direct Container::call() (not an HTTP request through this route), so
    // this throttle never applies to that internal path.
    Route::post('/purchase', [\App\Http\Controllers\PurchaseController::class, 'store'])
        ->middleware('throttle:20,1,purchase-store')
        ->name('purchase');
    Route::get('/purchase/callback/{token}', [\App\Http\Controllers\PurchaseController::class, 'paymentCallback'])->name('purchase.callback');
});

Route::post('/webhooks/moolre/payment', [\App\Http\Controllers\Webhooks\MoolreWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('webhooks.moolre.payment');
Route::post('/webhooks/payaza', [\App\Http\Controllers\Webhooks\PayazaWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('throttle:120,1,payaza-webhook')
    ->name('webhooks.payaza');
Route::post('/api/ussd', [\App\Http\Controllers\Api\UssdController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('ussd.gateway')
    ->name('api.ussd');
// GWO SEVO gateway (JSON). Same business logic, separate auth and wire format.
Route::post('/api/ussd/gwosevo', [\App\Http\Controllers\Api\GwoSevoUssdController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->middleware('ussd.gwosevo')
    ->name('api.ussd.gwosevo');
// Client-side polling endpoint for inline embed/iframe payment flows
Route::get('/payment/status/{reference}', [\App\Http\Controllers\PaymentStatusController::class, 'status'])
    ->name('payment.status');
Route::match(['GET', 'POST'], '/payment/callback', [PaymentCallbackController::class, 'handle'])
    ->middleware('throttle:60,1,payment-callback')
    ->name('payment.callback');

// Admin Authentication Routes
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['admin.only'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    // Vendor contact export. Admin-only: admin.only plus the stricter cms.admin gate (explicit guards, no default-to-admin),
    // re-checked in the FormRequest.
    Route::get('vendors/export', [\App\Http\Controllers\Admin\VendorContactExportController::class, 'show'])
        ->middleware('cms.admin')->name('vendors.export');
    Route::post('vendors/export/preview', [\App\Http\Controllers\Admin\VendorContactExportController::class, 'preview'])
        ->middleware(['cms.admin', 'throttle:30,1,vendor-export-preview'])->name('vendors.export.preview');
    Route::post('vendors/export/download', [\App\Http\Controllers\Admin\VendorContactExportController::class, 'download'])
        ->middleware(['cms.admin', 'throttle:10,1,vendor-export-download'])->name('vendors.export.download');
    Route::resource('vendors', AdminVendorController::class)->only(['index', 'update', 'destroy']);
    Route::post('vendors/{vendor}/adjust-balance', [AdminVendorController::class, 'adjustBalance'])->name('vendors.adjust-balance');
    Route::resource('network-services', AdminNetworkServiceController::class)
        ->except(['show'])
        ->parameters(['network-services' => 'network_service']);
    Route::post('vendors/{vendor}/approve', [AdminVendorController::class, 'approve'])->name('vendors.approve');
    Route::post('vendors/{vendor}/reject', [AdminVendorController::class, 'reject'])->name('vendors.reject');
    Route::post('vendors/{vendor}/disable-affiliate', [AdminVendorController::class, 'disableAffiliate'])->name('vendors.disable-affiliate');
    Route::post('vendors/{vendor}/tier', [AdminVendorController::class, 'updateTier'])->name('vendors.update-tier');
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);
    Route::post('orders/{order}/confirm-payment', [AdminOrderController::class, 'confirmPayment'])
        ->name('orders.confirm-payment');
    Route::resource('transactions', AdminTransactionController::class)->only(['index']);
    Route::post('transactions/{transaction}/confirm-payment', [AdminTransactionController::class, 'confirmPayment'])
        ->name('transactions.confirm-payment');
    Route::get('wallet-topups', [AdminWalletTopupController::class, 'index'])->name('wallet-topups.index');
    Route::get('withdrawals', [AdminWithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::post('withdrawals/{withdrawal}/refresh', [AdminWithdrawalController::class, 'refresh'])->name('withdrawals.refresh');
    Route::post('withdrawals/{withdrawal}/cancel', [AdminWithdrawalController::class, 'cancel'])->name('withdrawals.cancel');

    Route::get('reports', [\App\Http\Controllers\AdminReportsController::class, 'index'])->name('reports.index');

    // Utility Bills (global platform service): configuration + sales/recovery.
    Route::get('settings/utility-bills', [\App\Http\Controllers\Admin\UtilityBillSettingsController::class, 'index'])->name('utility-bills.settings');
    Route::put('settings/utility-bills/credentials', [\App\Http\Controllers\Admin\UtilityBillSettingsController::class, 'updateCredentials'])
        ->middleware('throttle:10,1')->name('utility-bills.settings.credentials');
    Route::post('settings/utility-bills/image', [\App\Http\Controllers\Admin\UtilityBillSettingsController::class, 'updateImage'])
        ->middleware('throttle:10,1')->name('utility-bills.settings.image');
    Route::post('settings/utility-bills/resume-wallet', [\App\Http\Controllers\Admin\UtilityBillSettingsController::class, 'resumeAfterWallet'])
        ->middleware('throttle:10,1')->name('utility-bills.settings.resume-wallet');
    Route::put('settings/utility-bills', [\App\Http\Controllers\Admin\UtilityBillSettingsController::class, 'update'])->name('utility-bills.settings.update');
    Route::get('utility-bill-sales', [\App\Http\Controllers\Admin\UtilityBillSalesController::class, 'index'])->name('utility-bill-sales.index');
    Route::get('utility-bill-sales/{order}', [\App\Http\Controllers\Admin\UtilityBillSalesController::class, 'show'])->whereNumber('order')->name('utility-bill-sales.show');
    Route::post('utility-bill-sales/{order}/retry', [\App\Http\Controllers\Admin\UtilityBillSalesController::class, 'retry'])
        ->whereNumber('order')->middleware('throttle:30,1,utility-admin-retry')->name('utility-bill-sales.retry');
    Route::post('utility-bill-sales/{order}/new-attempt', [\App\Http\Controllers\Admin\UtilityBillSalesController::class, 'newAttempt'])
        ->whereNumber('order')->middleware('throttle:10,1,utility-admin-new-attempt')->name('utility-bill-sales.new-attempt');
    Route::post('utility-bill-sales/{order}/refresh', [\App\Http\Controllers\Admin\UtilityBillSalesController::class, 'refresh'])
        ->whereNumber('order')->middleware('throttle:30,1,utility-admin-refresh')->name('utility-bill-sales.refresh');
    Route::get('utility-bill-incidents', [\App\Http\Controllers\Admin\UtilityBillIncidentsController::class, 'index'])->name('utility-bill-incidents.index');
    Route::get('utility-bill-incidents/{incident}', [\App\Http\Controllers\Admin\UtilityBillIncidentsController::class, 'show'])
        ->whereNumber('incident')->name('utility-bill-incidents.show');
    Route::post('utility-bill-sales/{order}/resume-polling', [\App\Http\Controllers\Admin\UtilityBillSalesController::class, 'resumePolling'])
        ->whereNumber('order')->middleware('throttle:10,1,utility-admin-resume-polling')->name('utility-bill-sales.resume-polling');

    // High-volume recipient number audit log
    Route::get('recipient-numbers', [\App\Http\Controllers\AdminRecipientNumberController::class, 'index'])->name('recipient-numbers.index');
    Route::get('recipient-numbers/export', [\App\Http\Controllers\AdminRecipientNumberController::class, 'export'])->name('recipient-numbers.export');
    Route::get('recipient-numbers/copy', [\App\Http\Controllers\AdminRecipientNumberController::class, 'copy'])->name('recipient-numbers.copy');
    // Payment Gateway Management - replaces legacy paystack-config

    // Payment Gateway Management
    Route::resource('payment-gateways', \App\Http\Controllers\Admin\PaymentGatewayController::class)
        ->parameters(['payment-gateways' => 'gateway']);
    Route::patch('payment-gateways/{gateway}/set-default', [\App\Http\Controllers\Admin\PaymentGatewayController::class, 'setDefault'])->name('payment-gateways.set-default');
    Route::patch('payment-gateways/{gateway}/toggle-active', [\App\Http\Controllers\Admin\PaymentGatewayController::class, 'toggleActive'])->name('payment-gateways.toggle-active');
    Route::post('payment-gateways/{gateway}/test', [\App\Http\Controllers\Admin\PaymentGatewayController::class, 'test'])->name('payment-gateways.test');

    // Payment Health — read-only operational monitoring (Phase 6). The
    // "recheck" action is the only mutating route here and is rate limited
    // since it triggers a real outbound gateway status query.
    Route::get('payment-health', [\App\Http\Controllers\Admin\PaymentHealthController::class, 'index'])
        ->name('payment-health.index');
    Route::post('payment-health/recheck', [\App\Http\Controllers\Admin\PaymentHealthController::class, 'recheck'])
        ->middleware('throttle:20,1')
        ->name('payment-health.recheck');

    // Admin Notifications
    Route::get('notifications', [AdminController::class, 'notifications'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [AdminController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('notifications/read-all', [AdminController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    // Consolidated Settings page (service availability, delivery status, vendor approval,
    // vendor tiers, tier promotions, tier history — all shown as tabs on one page).
    Route::get('settings/service-availability', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('settings.service-availability');
    Route::put('settings/service-availability', [\App\Http\Controllers\Admin\ServiceAvailabilityController::class, 'update'])->name('settings.service-availability.update');

    Route::get('settings/delivery-status', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('settings.delivery-status');
    Route::put('settings/delivery-status', [\App\Http\Controllers\Admin\DeliveryStatusController::class, 'update'])->name('settings.delivery-status.update');

    Route::get('settings/vendor-approval', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('settings.vendor-approval');
    Route::put('settings/vendor-approval', [\App\Http\Controllers\Admin\VendorApprovalSettingsController::class, 'update'])->name('settings.vendor-approval.update');

    Route::get('settings/platform-service-vendors', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('settings.platform-service-vendors');
    Route::put('settings/platform-service-vendors', [\App\Http\Controllers\Admin\PlatformServiceVendorController::class, 'update'])->name('settings.platform-service-vendors.update');

    // Email Settings
    Route::get('settings/email', [\App\Http\Controllers\Admin\EmailSettingsController::class, 'index'])->name('settings.email');
    Route::put('settings/email', [\App\Http\Controllers\Admin\EmailSettingsController::class, 'update'])->name('settings.email.update');
    Route::post('settings/email/test', [\App\Http\Controllers\Admin\EmailSettingsController::class, 'sendTestEmail'])->name('settings.email.test');

    // USSD Settings
    Route::get('settings/ussd', [\App\Http\Controllers\Admin\UssdSettingsController::class, 'index'])->name('settings.ussd');
    Route::put('settings/ussd', [\App\Http\Controllers\Admin\UssdSettingsController::class, 'update'])->name('settings.ussd.update');

    // USSD Subscription Plans
    Route::resource('ussd-plans', \App\Http\Controllers\Admin\UssdPlanController::class)
        ->except(['show'])
        ->parameters(['ussd-plans' => 'ussd_plan']);
    Route::patch('ussd-plans/{ussd_plan}/toggle-active', [\App\Http\Controllers\Admin\UssdPlanController::class, 'toggleActive'])
        ->name('ussd-plans.toggle-active');

    // USSD audit trail
    Route::get('ussd-events', [\App\Http\Controllers\Admin\UssdEventController::class, 'index'])
        ->name('ussd-events.index');

    // External Fulfillment Settings

    // Results Checker Admin Routes
    Route::prefix('results-checkers')->name('result-checkers.')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\AdminResultCheckerDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('pins', [\App\Http\Controllers\AdminResultCheckerPinsController::class, 'index'])
            ->name('pins.index');
        Route::post('pins', [\App\Http\Controllers\AdminResultCheckerPinsController::class, 'store'])
            ->name('pins.store');
        Route::get('orders', [\App\Http\Controllers\AdminResultCheckerOrdersController::class, 'index'])
            ->name('orders.index');
        Route::get('orders/{order}', [\App\Http\Controllers\AdminResultCheckerOrdersController::class, 'show'])
            ->name('orders.show');
        Route::post('orders/{order}/retry', [\App\Http\Controllers\AdminResultCheckerOrdersController::class, 'retry'])
            ->name('orders.retry');
        Route::post('orders/{order}/mark-failed', [\App\Http\Controllers\AdminResultCheckerOrdersController::class, 'markFailed'])
            ->name('orders.mark-failed');
        Route::patch('orders/{order}/status', [\App\Http\Controllers\AdminResultCheckerOrdersController::class, 'updateStatus'])
            ->name('orders.update-status');
    });

    // Support inbox (vendor <-> admin chat). Read state is per admin.
    Route::prefix('support')->name('support.')->group(function () {
        $c = \App\Http\Controllers\Admin\SupportInboxController::class;
        $q = \App\Http\Controllers\Admin\SupportQuickReplyController::class;
        Route::get('/', [$c, 'index'])->name('index');
        Route::get('unread-count', [$c, 'unreadCount'])->middleware('throttle:120,1,support-admin-unread')->name('unread');
        Route::get('quick-replies/available', [$c, 'quickReplies'])->name('quick-replies.available');
        Route::get('quick-replies', [$q, 'index'])->name('quick-replies.index');
        Route::post('quick-replies', [$q, 'store'])->name('quick-replies.store');
        Route::get('quick-replies/{reply}/edit', [$q, 'edit'])->whereNumber('reply')->name('quick-replies.edit');
        Route::put('quick-replies/{reply}', [$q, 'update'])->whereNumber('reply')->name('quick-replies.update');
        Route::post('quick-replies/{reply}/toggle', [$q, 'toggle'])->whereNumber('reply')->name('quick-replies.toggle');
        Route::post('quick-replies/{reply}/move', [$q, 'move'])->whereNumber('reply')->name('quick-replies.move');
        Route::delete('quick-replies/{reply}', [$q, 'destroy'])->whereNumber('reply')->name('quick-replies.destroy');
        Route::get('attachments/{attachmentId}', [$c, 'attachment'])->whereNumber('attachmentId')->name('attachments.show');
        Route::get('{conversationId}', [$c, 'show'])->whereNumber('conversationId')->name('show');
        Route::get('{conversationId}/messages', [$c, 'messages'])->whereNumber('conversationId')
            ->middleware('throttle:120,1,support-admin-poll')->name('messages');
        Route::post('{conversationId}/messages', [$c, 'send'])->whereNumber('conversationId')
            ->middleware('throttle:60,1,support-admin-send')->name('send');
        Route::post('{conversationId}/read', [$c, 'markRead'])->whereNumber('conversationId')->name('read');
        Route::post('{conversationId}/resolve', [$c, 'resolve'])->whereNumber('conversationId')->name('resolve');
        Route::post('{conversationId}/close', [$c, 'close'])->whereNumber('conversationId')->name('close');
        Route::post('{conversationId}/reopen', [$c, 'reopen'])->whereNumber('conversationId')->name('reopen');
    });

    // Manual Queue Run Trigger (scheduler-bridge)
    Route::post('queue/run', [\App\Http\Controllers\Admin\ManualQueueRunController::class, 'run'])->name('queue.run');

    // Vendor Tier Management — index is folded into the consolidated Settings page above.
    Route::resource('vendor-tiers', \App\Http\Controllers\Admin\VendorTierController::class)
        ->except(['index'])
        ->parameters(['vendor-tiers' => 'vendorTier']);
    Route::get('vendor-tiers', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('vendor-tiers.index');
    Route::post('vendor-tiers/reorder', [\App\Http\Controllers\Admin\VendorTierController::class, 'reorder'])->name('vendor-tiers.reorder');

    // Vendor Tier Promotion Queue
    Route::get('vendor-tier-promotions', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('vendor-tier-promotions.index');
    Route::post('vendor-tier-promotions/{vendor}/approve', [\App\Http\Controllers\Admin\VendorTierPromotionController::class, 'approve'])->name('vendor-tier-promotions.approve');
    Route::post('vendor-tier-promotions/{vendor}/reject', [\App\Http\Controllers\Admin\VendorTierPromotionController::class, 'reject'])->name('vendor-tier-promotions.reject');

    // Vendor Learning Center: tutorials (admin-managed YouTube links).
    Route::resource('tutorials', \App\Http\Controllers\Admin\VendorTutorialController::class)
        ->except(['show'])
        ->parameters(['tutorials' => 'tutorial'])
        ->whereNumber('tutorial');
    Route::get('tutorials/{tutorial}/preview', [\App\Http\Controllers\Admin\VendorTutorialController::class, 'preview'])->whereNumber('tutorial')->name('tutorials.preview');
    Route::post('tutorials/{tutorial}/publish', [\App\Http\Controllers\Admin\VendorTutorialController::class, 'publish'])->whereNumber('tutorial')->name('tutorials.publish');
    Route::post('tutorials/{tutorial}/unpublish', [\App\Http\Controllers\Admin\VendorTutorialController::class, 'unpublish'])->whereNumber('tutorial')->name('tutorials.unpublish');
    // Vendor Tier History / Audit Log
    Route::get('vendor-tier-history', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('vendor-tier-history.index');
});
Route::get('/vendor/product/create', [ProductController::class, 'create'])->name('product.create');
Route::post('/vendor/product', [ProductController::class, 'store'])->name('product.store');
Route::get('/vendor/product/{id}/edit', [ProductController::class, 'edit'])->name('product.edit');
Route::put('/vendor/product/{id}', [ProductController::class, 'update'])->name('product.update');
Route::middleware(['web', 'admin.only'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('result-checker-pricing-tiers', [AdminResultCheckerPricingTierController::class, 'store'])->name('result-checker-pricing-tiers.store');
    Route::delete('result-checker-pricing-tiers/{tier}', [AdminResultCheckerPricingTierController::class, 'destroy'])->name('result-checker-pricing-tiers.destroy');
    Route::patch('results-checkers/base-price', [AdminResultCheckerPinsController::class, 'updateBasePrice'])->name('result-checkers.base-price.update');
});

// Content management (public pages + admin Content section).
require __DIR__.'/cms.php';
