<?php

use Illuminate\Support\Facades\Route;

test('lists the public pages in the sitemap', function () {
    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
        ->assertSee('<loc>' . route('home') . '</loc>', false)
        ->assertSee('<loc>' . route('costs') . '</loc>', false)
        ->assertSee('<loc>' . route('privacy') . '</loc>', false)
        ->assertSee('<loc>' . route('terms') . '</loc>', false)
        ->assertSee('<loc>' . route('delete-account') . '</loc>', false)
        ->assertSee('<loc>' . route('alternatives.show', 'maple') . '</loc>', false);
});

test('lists any route marked for the sitemap, including one page per parameter', function () {
    Route::get('sitemap-test-page', fn () => 'ok')->name('sitemap-test.page')->inSitemap();
    Route::get('sitemap-test/{slug}', fn () => 'ok')->name('sitemap-test.show')->inSitemap([SitemapTestPages::class, 'slugs']);
    Route::get('sitemap-test-hidden', fn () => 'ok')->name('sitemap-test.hidden');
    Route::getRoutes()->refreshNameLookups();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertSee('<loc>' . route('sitemap-test.page') . '</loc>', false)
        ->assertSee('<loc>' . route('sitemap-test.show', 'one') . '</loc>', false)
        ->assertSee('<loc>' . route('sitemap-test.show', 'two') . '</loc>', false)
        ->assertDontSee(route('sitemap-test.hidden'), false);
});

test('leaves signed-in pages out of the sitemap', function () {
    $this->get(route('sitemap'))
        ->assertOk()
        ->assertDontSee('/login', false)
        ->assertDontSee('/dashboard', false);
});

test('robots.txt points crawlers at the sitemaps', function () {
    expect(file_get_contents(public_path('robots.txt')))
        ->toContain('Sitemap: https://sunnyhome.app/sitemap.xml')
        ->toContain('Sitemap: https://sunnyhome.app/docs/sitemap.xml');
});

class SitemapTestPages
{
    /** @return list<string> */
    public static function slugs(): array
    {
        return ['one', 'two'];
    }
}
