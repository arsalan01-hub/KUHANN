<?php

declare(strict_types=1);

$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);

// Catalogue & search
$router->get('/trucks', [ListingController::class, 'index']);
$router->get('/trailers', [ListingController::class, 'index']);
$router->get('/commercial-vehicles', [ListingController::class, 'index']);
$router->get('/search', [ListingController::class, 'index']);
$router->get('/category/{slug}', [ListingController::class, 'category']);
$router->get('/vehicle/{id:[0-9]+}-{slug}', [ListingController::class, 'show']);
$router->get('/api/models', [ListingController::class, 'models']);

// Sellers
$router->get('/sellers', [SellerController::class, 'index']);
$router->get('/seller/{id:[0-9]+}', [SellerController::class, 'show']);

// Comparison & favourites
$router->get('/compare', [ListingController::class, 'compare']);
$router->post('/compare/add', [ListingController::class, 'compareAdd']);
$router->post('/compare/remove', [ListingController::class, 'compareRemove']);
$router->post('/compare/clear', [ListingController::class, 'compareClear']);
$router->post('/favorites/toggle', [AccountController::class, 'toggleFavorite']);
$router->get('/favorites', [AccountController::class, 'favorites']);

// Authentication
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgot']);
$router->post('/forgot-password', [AuthController::class, 'sendReset']);
$router->get('/reset-password', [AuthController::class, 'showReset']);
$router->post('/reset-password', [AuthController::class, 'reset']);

// Buyer account
$router->get('/account', [AccountController::class, 'dashboard']);
$router->get('/account/favorites', [AccountController::class, 'favorites']);
$router->get('/account/saved-searches', [AccountController::class, 'savedSearches']);
$router->post('/saved-searches', [AccountController::class, 'saveSearch']);
$router->post('/saved-searches/{id:[0-9]+}/delete', [AccountController::class, 'deleteSavedSearch']);
$router->post('/saved-searches/{id:[0-9]+}/rename', [AccountController::class, 'renameSavedSearch']);
$router->get('/account/inquiries', [AccountController::class, 'inquiries']);
$router->post('/inquiries', [AccountController::class, 'storeInquiry']);
$router->post('/reports', [AccountController::class, 'storeReport']);
$router->get('/account/profile', [AccountController::class, 'profile']);
$router->post('/account/profile', [AccountController::class, 'updateProfile']);
$router->post('/account/password', [AccountController::class, 'changePassword']);

// Messaging & notifications
$router->get('/messages', [MessageController::class, 'index']);
$router->post('/messages/start', [MessageController::class, 'start']);
$router->get('/messages/{id:[0-9]+}', [MessageController::class, 'show']);
$router->post('/messages/{id:[0-9]+}/send', [MessageController::class, 'send']);
$router->get('/notifications', [NotificationController::class, 'index']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
$router->post('/notifications/{id:[0-9]+}/read', [NotificationController::class, 'read']);

// Seller dashboard
$router->get('/dashboard', [SellerDashboardController::class, 'index']);
$router->get('/dashboard/listings', [SellerDashboardController::class, 'listings']);
$router->get('/dashboard/listings/create', [SellerDashboardController::class, 'create']);
$router->post('/dashboard/listings', [SellerDashboardController::class, 'store']);
$router->get('/dashboard/listings/{id:[0-9]+}/edit', [SellerDashboardController::class, 'edit']);
$router->post('/dashboard/listings/{id:[0-9]+}', [SellerDashboardController::class, 'update']);
$router->post('/dashboard/listings/{id:[0-9]+}/submit', [SellerDashboardController::class, 'submit']);
$router->post('/dashboard/listings/{id:[0-9]+}/status', [SellerDashboardController::class, 'changeStatus']);
$router->post('/dashboard/listings/{id:[0-9]+}/images', [SellerDashboardController::class, 'uploadImages']);
$router->post('/dashboard/listings/{id:[0-9]+}/images/{image:[0-9]+}/primary', [SellerDashboardController::class, 'primaryImage']);
$router->post('/dashboard/listings/{id:[0-9]+}/images/{image:[0-9]+}/move', [SellerDashboardController::class, 'moveImage']);
$router->post('/dashboard/listings/{id:[0-9]+}/images/{image:[0-9]+}/delete', [SellerDashboardController::class, 'deleteImage']);
$router->get('/dashboard/inquiries', [SellerDashboardController::class, 'inquiries']);
$router->get('/dashboard/profile', [SellerDashboardController::class, 'profile']);
$router->post('/dashboard/profile', [SellerDashboardController::class, 'updateProfile']);

// Administration
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/listings', [AdminListingController::class, 'index']);
$router->get('/admin/listings/{id:[0-9]+}', [AdminListingController::class, 'show']);
$router->post('/admin/listings/{id:[0-9]+}/action', [AdminListingController::class, 'action']);
$router->get('/admin/sellers', [AdminSellerController::class, 'index']);
$router->post('/admin/sellers/{id:[0-9]+}/verify', [AdminSellerController::class, 'verify']);
$router->get('/admin/reports', [AdminReportController::class, 'index']);
$router->post('/admin/reports/{id:[0-9]+}/status', [AdminReportController::class, 'status']);
$router->get('/admin/messages', [AdminReportController::class, 'messages']);
$router->post('/admin/messages/{id:[0-9]+}/delete', [AdminReportController::class, 'deleteMessage']);
$router->get('/admin/users', [AdminUserController::class, 'index']);
$router->post('/admin/users', [AdminUserController::class, 'store']);
$router->post('/admin/users/{id:[0-9]+}', [AdminUserController::class, 'update']);
$router->get('/admin/catalog', [AdminCatalogController::class, 'index']);
$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->post('/admin/categories', [AdminCategoryController::class, 'save']);
$router->post('/admin/categories/{id:[0-9]+}/delete', [AdminCategoryController::class, 'delete']);
$router->post('/admin/catalog/brand', [AdminCatalogController::class, 'saveBrand']);
$router->post('/admin/catalog/brand/{id:[0-9]+}/delete', [AdminCatalogController::class, 'deleteBrand']);
$router->post('/admin/catalog/model', [AdminCatalogController::class, 'saveModel']);
$router->post('/admin/catalog/model/{id:[0-9]+}/delete', [AdminCatalogController::class, 'deleteModel']);
$router->post('/admin/catalog/country', [AdminCatalogController::class, 'saveCountry']);
$router->get('/admin/settings', [AdminSettingsController::class, 'index']);
$router->post('/admin/settings', [AdminSettingsController::class, 'save']);
$router->get('/admin/content', [AdminContentController::class, 'index']);
$router->post('/admin/content', [AdminContentController::class, 'save']);
$router->get('/admin/permissions', [AdminPermissionController::class, 'index']);
$router->post('/admin/permissions', [AdminPermissionController::class, 'save']);
$router->get('/admin/audit-logs', [AdminAuditController::class, 'index']);

// Static & SEO
$router->get('/about', [PageController::class, 'about']);
$router->get('/contact', [PageController::class, 'contact']);
$router->post('/contact', [PageController::class, 'sendContact']);
$router->get('/privacy-policy', [PageController::class, 'privacy']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/sitemap.xml', [PageController::class, 'sitemap']);
$router->get('/robots.txt', [PageController::class, 'robots']);
