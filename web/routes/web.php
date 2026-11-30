<?php

use App\Http\Controllers\AlternativeController;
use App\Http\Controllers\AppLinkAssociationController;
use App\Http\Controllers\CostsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Support\Alternatives;
use Illuminate\Support\Facades\Route;
use Laravel\Head\Facades\Schema;

Route::view('/', 'welcome')->name('home')->withHead(schema: [
    Schema::webSite()
        ->name('SunnyHome')
        ->url(config('app.url'))
        ->toJsonLd(),
    Schema::webApplication()
        ->name('SunnyHome')
        ->url(config('app.url'))
        ->description('Recipes, lists, routines, calendars, and everything in storage, shared with your whole family.')
        ->applicationCategory('LifestyleApplication')
        ->operatingSystem('Web')
        ->isAccessibleForFree(true)
        ->offers(Schema::offer()->price(0)->currency('USD'))
        ->author(Schema::person()->name('Andy Swick'))
        ->sameAs(['https://github.com/techenby/sunnyhome'])
        ->toJsonLd(),
])->inSitemap();
Route::view('privacy', 'legal.privacy')->name('privacy')->withHead(title: 'Privacy Policy')->inSitemap();
Route::view('terms', 'legal.terms')->name('terms')->withHead(title: 'Terms of Service')->inSitemap();
Route::view('delete-account', 'legal.delete-account')->name('delete-account')->withHead(title: 'Delete your account')->inSitemap();
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('costs', CostsController::class)->name('costs')->withHead(title: 'What it costs')->inSitemap();
Route::get('alternatives/{alternative}', AlternativeController::class)->whereIn('alternative', Alternatives::slugs())->name('alternatives.show')->inSitemap([Alternatives::class, 'slugs']);

Route::get('.well-known/apple-app-site-association', [AppLinkAssociationController::class, 'apple'])->name('app-links.apple');
Route::get('.well-known/assetlinks.json', [AppLinkAssociationController::class, 'android'])->name('app-links.android');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::livewire('dashboard', 'pages::dashboard')->name('dashboard')->withHead(title: 'Dashboard');
        Route::livewire('welcome', 'pages::onboarding')->name('onboarding')->withHead(title: 'Set up your home');
    });

require __DIR__ . '/inventory.php';
require __DIR__ . '/kiosk.php';
require __DIR__ . '/lists.php';
require __DIR__ . '/recipes.php';
require __DIR__ . '/routines.php';
require __DIR__ . '/settings.php';
