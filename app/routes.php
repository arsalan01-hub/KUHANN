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

// Static & SEO
$router->get('/about', [PageController::class, 'about']);
$router->get('/contact', [PageController::class, 'contact']);
$router->post('/contact', [PageController::class, 'sendContact']);
$router->get('/privacy-policy', [PageController::class, 'privacy']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/sitemap.xml', [PageController::class, 'sitemap']);
$router->get('/robots.txt', [PageController::class, 'robots']);
