<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PigeonController;
use App\Http\Controllers\RaceController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\FederationController;
use App\Http\Controllers\SystemUserController;
use App\Http\Controllers\CompanyClubController;
use App\Http\Controllers\CompanyProfileController;

Route::get('/user', function (Request $request) {
    $user = $request->user();
    $user->load('club');
    return $user;
})->middleware('auth:sanctum');

// User profile endpoints
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user/statistics', [AuthController::class, 'getUserStatistics']);
    Route::get('/user/achievements', [AuthController::class, 'getUserAchievements']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/user/avatar', [AuthController::class, 'uploadAvatar']);
    Route::post('/user/change-password', [AuthController::class, 'changePassword']);
    Route::post('/user/delete-account', [AuthController::class, 'deleteAccount']);
});

// Public endpoints
Route::get('/clubs', [AuthController::class, 'getClubs']);

// Test endpoint for debugging
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is working',
        'timestamp' => now()->toISOString()
    ]);
});

// Debug endpoints
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/debug/info', [App\Http\Controllers\DebugController::class, 'getDebugInfo']);
    Route::post('/debug/create-test-participant', [App\Http\Controllers\DebugController::class, 'createTestParticipants']);
    Route::get('/debug/routes', function () {
        $routes = collect(Route::getRoutes())->filter(function ($route) {
            return str_contains($route->uri(), 'races');
        })->map(function ($route) {
            return [
                'uri' => $route->uri(),
                'methods' => $route->methods(),
                'name' => $route->getName()
            ];
        });
        
        return response()->json([
            'success' => true,
            'data' => $routes
        ]);
    });
});

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('validate-remember-token', [AuthController::class, 'validateRememberToken']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('verify-email', [AuthController::class, 'verifyEmail']);
});

// Federation Routes
Route::prefix('v1/federation')->middleware('auth:sanctum')->group(function () {
    // Dashboard route
    Route::get('dashboard', [FederationController::class, 'getDashboard']);
    
    // Reports routes
    Route::get('reports', [FederationController::class, 'getReports']);
    Route::get('reports/clubs/detailed', [FederationController::class, 'getClubesDetailedReport']);
    
    // Club management routes
    Route::get('clubs', [FederationController::class, 'getClubs']);
    Route::post('clubs', [FederationController::class, 'store']);
    Route::get('clubs/{id}', [FederationController::class, 'show']);
    Route::put('clubs/{id}', [FederationController::class, 'update']);
    Route::delete('clubs/{id}', [FederationController::class, 'deleteClub']);
    
    // Race management routes
    Route::get('races', [FederationController::class, 'getRaces']);
    Route::get('races/{id}', [FederationController::class, 'getRaceDetails']);
    Route::post('races/{id}/approve', [FederationController::class, 'approveRace']);
    Route::post('races/{id}/reject', [FederationController::class, 'rejectRace']);
    Route::post('races/{id}/certificates', [FederationController::class, 'issueCertificates']);
    
    // Member management routes
    Route::get('members', [FederationController::class, 'getMembers']);
    Route::put('members/{id}/status', [FederationController::class, 'updateMemberStatus']);
    
    // Settings routes
    Route::get('settings', [FederationController::class, 'getSettings']);
    Route::put('settings', [FederationController::class, 'updateSettings']);
    Route::post('settings/reset', [FederationController::class, 'resetSettingsToDefaults']);
});

// Protected routes that require authentication
Route::middleware('auth:sanctum')->group(function () {
    
    // Pigeon Management Routes
    Route::apiResource('pigeons', PigeonController::class);
    
    // Additional pigeon-specific routes
    Route::get('pigeons/{pigeon}/stats', [PigeonController::class, 'stats'])
         ->name('pigeons.stats');
    
    Route::get('pigeons/{pigeon}/history', [PigeonController::class, 'history'])
         ->name('pigeons.history');
    
    // Device Management Routes
    Route::apiResource('devices', App\Http\Controllers\Api\V1\Racer\DeviceController::class);
    Route::post('devices/readings', [App\Http\Controllers\Api\V1\Racer\DeviceController::class, 'receiveReadings']);
    Route::get('devices/statistics', [App\Http\Controllers\Api\V1\Racer\DeviceController::class, 'statistics']);
    Route::post('devices/{device}/sync', [App\Http\Controllers\Api\V1\Racer\DeviceController::class, 'sync']);
    Route::get('devices/{device}/readings', [App\Http\Controllers\Api\V1\Racer\DeviceController::class, 'getReadings']);
    
    // Race-specific routes (must come BEFORE apiResource to avoid conflicts)
    Route::get('races/registered', [RaceController::class, 'registered'])
         ->name('races.registered');
    
    // Alternative routes for registered races (in case Flutter is calling different endpoint)
    Route::get('races/registered-races', [RaceController::class, 'registered'])
         ->name('races.registered-races');
    
    // Additional specific routes to handle different Flutter calls
    Route::get('races/my-races', [RaceController::class, 'registered'])
         ->name('races.my-races');
    
    Route::get('races/participating', [RaceController::class, 'registered'])
         ->name('races.participating');
    
    // Additional race listing routes
    Route::get('races/available', [RaceController::class, 'index'])
         ->name('races.available');
    
    // Debug endpoint for all races
    Route::get('races/all', [RaceController::class, 'index'])
         ->name('races.all');
    
    // Race Management Routes (must come AFTER specific routes)
    Route::apiResource('races', RaceController::class);
    
    // Catch-all route for debugging race-related calls
    Route::get('races/debug/{any}', function ($any) {
        return response()->json([
            'success' => false,
            'message' => 'Route not found',
            'requested' => $any,
            'available_routes' => [
                'races/registered',
                'races/available',
                'races/{id}',
                'races/{id}/participants'
            ]
        ], 404);
    })->where('any', '.*');
    
    Route::post('races/{race}/join', [RaceController::class, 'join'])
         ->name('races.join');
    
    Route::post('races/{race}/leave', [RaceController::class, 'leave'])
         ->name('races.leave');
    
    Route::get('races/{race}/participants', [RaceController::class, 'participants'])
         ->name('races.participants');
    
    Route::get('races/{race}/results', [RaceController::class, 'results'])
         ->name('races.results');
    
    Route::get('races/{race}/live', [RaceController::class, 'liveTracking'])
         ->name('races.live');
    
    // Race Participants Management Routes
    Route::get('races/{race}/participants', [App\Http\Controllers\RaceParticipantController::class, 'index'])
         ->name('races.participants.index');
    
    Route::post('races/{race}/participants/register', [App\Http\Controllers\RaceParticipantController::class, 'register'])
         ->name('races.participants.register');
    
    Route::post('races/{race}/participants/unregister', [App\Http\Controllers\RaceParticipantController::class, 'unregister'])
         ->name('races.participants.unregister');
    
    Route::get('races/{race}/participants/{participant}', [App\Http\Controllers\RaceParticipantController::class, 'show'])
         ->name('races.participants.show');
    
    Route::put('races/{race}/participants/{participant}', [App\Http\Controllers\RaceParticipantController::class, 'update'])
         ->name('races.participants.update');
    
    Route::delete('races/{race}/participants/{participant}', [App\Http\Controllers\RaceParticipantController::class, 'destroy'])
         ->name('races.participants.destroy');
    
    Route::get('races/{race}/participants/statistics', [App\Http\Controllers\RaceParticipantController::class, 'statistics'])
         ->name('races.participants.statistics');
    
    Route::get('races/{race}/participants/live-tracking', [App\Http\Controllers\RaceParticipantController::class, 'liveTracking'])
         ->name('races.participants.live-tracking');
    
    // Training Management Routes
    Route::apiResource('trainings', TrainingController::class);
    
    // Additional training-specific routes
    Route::get('trainings/{training}/results', [TrainingController::class, 'results'])
         ->name('trainings.results');
    
    Route::post('trainings/{training}/results', [TrainingController::class, 'saveResults'])
         ->name('trainings.save-results');
    
    Route::post('trainings/{training}/pigeons', [TrainingController::class, 'addPigeon'])
         ->name('trainings.add-pigeon');
    
    Route::delete('trainings/{training}/pigeons', [TrainingController::class, 'removePigeon'])
         ->name('trainings.remove-pigeon');
    
    Route::get('trainings/{training}/statistics', [TrainingController::class, 'statistics'])
         ->name('trainings.statistics');
    
    // Notification Management Routes - Specific routes first to avoid conflicts
    Route::get('notifications/statistics', [NotificationController::class, 'statistics'])
         ->name('notifications.statistics');
    
    Route::get('notifications/settings', [NotificationController::class, 'settings'])
         ->name('notifications.settings');
    
    Route::put('notifications/settings', [NotificationController::class, 'updateSettings'])
         ->name('notifications.update-settings');
    
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])
         ->name('notifications.mark-all-read');
    
    // Resource routes
    Route::apiResource('notifications', NotificationController::class);
    
    // Additional notification-specific routes
    Route::post('notifications/{notification}/mark-read', [NotificationController::class, 'markAsRead'])
         ->name('notifications.mark-read');
    
    Route::post('notifications/{notification}/mark-unread', [NotificationController::class, 'markAsUnread'])
         ->name('notifications.mark-unread');
    
    Route::post('notifications/{notification}/archive', [NotificationController::class, 'archive'])
         ->name('notifications.archive');
    
    Route::post('notifications/{notification}/dismiss', [NotificationController::class, 'dismiss'])
         ->name('notifications.dismiss');
    
    // Subscription Management Routes
    Route::get('subscriptions/plans', [SubscriptionController::class, 'getPlans'])
         ->name('subscriptions.plans');
    
    // Additional subscription-specific routes (must come before resource routes)
    Route::post('subscriptions/subscribe', [SubscriptionController::class, 'subscribe'])
         ->name('subscriptions.subscribe');
    
    Route::get('subscriptions/statistics', [SubscriptionController::class, 'statistics'])
         ->name('subscriptions.statistics');
    
    Route::get('subscriptions/payment-history', [SubscriptionController::class, 'paymentHistory'])
         ->name('subscriptions.payment-history');
    
    Route::get('subscriptions/invoice-history', [SubscriptionController::class, 'invoiceHistory'])
         ->name('subscriptions.invoice-history');
    
    Route::get('subscriptions/race-fees', [SubscriptionController::class, 'raceFees'])
         ->name('subscriptions.race-fees');
    
    // Resource routes
    Route::apiResource('subscriptions', SubscriptionController::class);
    
    // Additional subscription-specific routes with parameters
    Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
         ->name('subscriptions.cancel');
    
    Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])
         ->name('subscriptions.renew');
    
    Route::post('subscriptions/downgrade-to-free', [SubscriptionController::class, 'downgradeToFree'])
         ->name('subscriptions.downgrade-to-free');
    
    // Shop/E-commerce Routes
    Route::prefix('shop')->group(function () {
        // Categories (public)
        Route::get('categories', [ShopController::class, 'getCategories'])
             ->name('shop.categories');
        
        Route::get('categories/{id}', [ShopController::class, 'getCategory'])
             ->name('shop.category');
        
        // Products (public)
        Route::get('products', [ShopController::class, 'getProducts'])
             ->name('shop.products');
        
        Route::get('products/featured', [ShopController::class, 'getFeaturedProducts'])
             ->name('shop.featured-products');
        
        Route::get('products/sale', [ShopController::class, 'getProductsOnSale'])
             ->name('shop.products-sale');
        
        Route::get('products/{id}', [ShopController::class, 'getProduct'])
             ->name('shop.product');
        
        // Cart (authenticated)
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('cart', [ShopController::class, 'getCart'])
                 ->name('shop.cart');
            
            Route::post('cart/add', [ShopController::class, 'addToCart'])
                 ->name('shop.cart.add');
            
            Route::put('cart/{id}', [ShopController::class, 'updateCartItem'])
                 ->name('shop.cart.update');
            
            Route::delete('cart/{id}', [ShopController::class, 'removeFromCart'])
                 ->name('shop.cart.remove');
            
            Route::delete('cart', [ShopController::class, 'clearCart'])
                 ->name('shop.cart.clear');
            
            // Coupons
            Route::post('coupons/validate', [ShopController::class, 'validateCoupon'])
                 ->name('shop.coupons.validate');
            
            // Orders
            Route::post('orders', [ShopController::class, 'createOrder'])
                 ->name('shop.orders.create');
            
            Route::get('orders', [ShopController::class, 'getUserOrders'])
                 ->name('shop.orders');
            
            Route::get('orders/{id}', [ShopController::class, 'getOrder'])
                 ->name('shop.order');
            
            Route::post('orders/{id}/cancel', [ShopController::class, 'cancelOrder'])
                 ->name('shop.order.cancel');
        });
        
        // Admin routes
        Route::middleware(['auth:sanctum', 'role:company'])->group(function () {
            Route::get('admin/orders', [ShopController::class, 'getAllOrders'])
                 ->name('shop.admin.orders');
            
            Route::put('admin/orders/{id}/status', [ShopController::class, 'updateOrderStatus'])
                 ->name('shop.admin.order.status');
            
            Route::get('admin/statistics', [ShopController::class, 'getShopStatistics'])
                 ->name('shop.admin.statistics');
        });
    });
});

// Payment Routes
Route::middleware('auth:sanctum')->group(function () {
    // Payment Gateway Routes
    Route::get('payment/gateways', [PaymentController::class, 'getAvailableGateways'])
         ->name('payment.gateways');
    
    // Payment Processing Routes
    Route::post('payment/order', [PaymentController::class, 'processOrderPayment'])
         ->name('payment.order');
    
    Route::post('payment/subscription', [PaymentController::class, 'processSubscriptionPayment'])
         ->name('payment.subscription');
    
    // Payment Management Routes
    Route::post('payment/verify', [PaymentController::class, 'verifyPayment'])
         ->name('payment.verify');
    
    Route::post('payment/refund', [PaymentController::class, 'refundPayment'])
         ->name('payment.refund');
    
    Route::get('payment/history', [PaymentController::class, 'getPaymentHistory'])
         ->name('payment.history');
    
    Route::get('payment/{paymentId}', [PaymentController::class, 'getPaymentDetails'])
         ->name('payment.details');
});

// Payment Webhook Routes (No authentication required)
Route::post('payment/webhook/{gateway}', [PaymentController::class, 'handleWebhook'])
     ->name('payment.webhook');

// System Management Routes (Company Admin Only)
Route::middleware(['auth:sanctum', 'role:company'])->prefix('system')->group(function () {
    // System Users Management
    Route::get('users', [SystemUserController::class, 'index']);
    Route::get('users/{id}', [SystemUserController::class, 'show']);
    Route::post('users', [SystemUserController::class, 'store']);
    Route::put('users/{id}', [SystemUserController::class, 'update']);
    Route::delete('users/{id}', [SystemUserController::class, 'destroy']);
    Route::get('users/statistics', [SystemUserController::class, 'statistics']);
});

// Club Dashboard Routes (Club Admin/Owner Only)
Route::middleware(['auth:sanctum', 'role:club'])->prefix('club/dashboard')->group(function () {
    // Statistics endpoints
    Route::get('stats', [App\Http\Controllers\ClubDashboardController::class, 'getStats']);
    Route::get('stats/members', [App\Http\Controllers\ClubDashboardController::class, 'getMemberStats']);
    Route::get('stats/races', [App\Http\Controllers\ClubDashboardController::class, 'getRaceStats']);
    Route::get('stats/pigeons', [App\Http\Controllers\ClubDashboardController::class, 'getPigeonStats']);
    Route::get('stats/revenue', [App\Http\Controllers\ClubDashboardController::class, 'getRevenueStats']);
    
    // Notification endpoints
    Route::get('notifications', [App\Http\Controllers\ClubDashboardController::class, 'getNotifications']);
    Route::put('notifications/{id}/read', [App\Http\Controllers\ClubDashboardController::class, 'markNotificationRead']);
    Route::put('notifications/mark-all-read', [App\Http\Controllers\ClubDashboardController::class, 'markAllNotificationsRead']);
    Route::delete('notifications/{id}', [App\Http\Controllers\ClubDashboardController::class, 'deleteNotification']);
    
    // Quick actions
    Route::get('quick-actions', [App\Http\Controllers\ClubDashboardController::class, 'getQuickActions']);
});

// Club Member Management Routes (Club Admin/Owner Only)
Route::middleware(['auth:sanctum', 'role:club'])->prefix('club/members')->group(function () {
    // List and create members
    Route::get('/', [App\Http\Controllers\ClubMemberController::class, 'index']);
    Route::post('/', [App\Http\Controllers\ClubMemberController::class, 'store']);
    
    // Get overview/summary
    Route::get('overview', [App\Http\Controllers\ClubMemberController::class, 'getOverview']);
    
    // Member-specific operations
    Route::get('{memberId}', [App\Http\Controllers\ClubMemberController::class, 'show']);
    Route::put('{memberId}', [App\Http\Controllers\ClubMemberController::class, 'update']);
    Route::delete('{memberId}', [App\Http\Controllers\ClubMemberController::class, 'destroy']);
    
    // Status management
    Route::post('{memberId}/change-status', [App\Http\Controllers\ClubMemberController::class, 'changeStatus']);
    Route::post('{memberId}/payment-status', [App\Http\Controllers\ClubMemberController::class, 'updatePaymentStatus']);
    
    // Statistics
    Route::get('{memberId}/statistics', [App\Http\Controllers\ClubMemberController::class, 'getStatistics']);
});

// Company Club Management Routes (Company Admin Only)
Route::middleware(['auth:sanctum', 'role:company'])->prefix('company')->group(function () {
    // Club Management
    Route::get('clubs', [CompanyClubController::class, 'index']);
    Route::get('clubs/{id}', [CompanyClubController::class, 'show']);
    Route::post('clubs', [CompanyClubController::class, 'store']);
    Route::put('clubs/{id}', [CompanyClubController::class, 'update']);
    Route::delete('clubs/{id}', [CompanyClubController::class, 'destroy']);
    Route::patch('clubs/{id}/toggle-status', [CompanyClubController::class, 'toggleStatus']);
    Route::get('clubs/statistics', [CompanyClubController::class, 'statistics']);
    
    // Company Profile Management
    Route::get('profile', [CompanyProfileController::class, 'show']);
    Route::put('profile', [CompanyProfileController::class, 'update']);
    Route::post('profile/change-password', [CompanyProfileController::class, 'changePassword']);
    Route::post('profile/upload-avatar', [CompanyProfileController::class, 'uploadAvatar']);
    Route::get('profile/statistics', [CompanyProfileController::class, 'statistics']);
});
