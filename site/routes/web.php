<?php

use App\Http\Controllers\AppRedirectController;
use App\Http\Controllers\SitemapController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::withoutMiddleware(PreventRequestForgery::class)->group(function () {
    Route::any('i/{path}', AppRedirectController::class)->where('path', '.*');
    Route::any('recipes/shared/{path}', AppRedirectController::class)->where('path', '.*');

    Route::any('{prefix}/{path?}', fn (Request $request) => AppRedirectController::to($request))
        ->whereIn('prefix', [
            'api', 'docs', 'email', 'forgot-password', 'kiosk', 'login', 'logout', 'mcp', 'oauth',
            'passkeys', 'register', 'reset-password', 'sanctum', 'settings', 'storage',
            'two-factor-challenge', 'user',
        ])
        ->where('path', '.*');

    Route::any('.well-known/{path}', fn (Request $request) => AppRedirectController::to($request))
        ->where('path', 'oauth-.*');
});
