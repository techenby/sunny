<?php

use App\Support\SunnyApp;

test('displays the landing page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(asset('icon.svg'))
        ->assertSee('Log in')
        ->assertSee('Register')
        ->assertSee('Get started')
        ->assertSee('Your household, organized')
        ->assertSeeInOrder(['id="features"', 'id="kiosk"', 'id="mobile"', 'id="assistant"', 'id="built-by"'], false)
        ->assertSee('Built by Andy Swick')
        ->assertSee(config('sunny.github_url'))
        ->assertSee(SunnyApp::url('register'))
        ->assertSee(SunnyApp::url('login'))
        ->assertSee('href="/docs"', false)
        ->assertSee('href="/costs"', false)
        ->assertSee('href="/privacy"', false)
        ->assertSee('href="/terms"', false)
        ->assertSee('href="/delete-account"', false);
});

test('includes a description and preview image for link previews', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<title>' . config('app.name') . '</title>', false)
        ->assertSee('<meta name="description" content="Recipes, lists, routines, calendars, and everything in storage', false)
        ->assertSee('<meta property="og:title" content="' . config('app.name') . '">', false)
        ->assertSee('<meta property="og:image" content="' . asset('images/og-image.png') . '">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

    expect(public_path('images/og-image.png'))->toBeFile();
});

test('describes the app with structured data', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('"@type":"WebSite","name":"SunnyHome"', false)
        ->assertSee('"@type":"WebApplication","name":"SunnyHome"', false)
        ->assertSee('"offers":{"@type":"Offer","price":0,"priceCurrency":"USD"}', false);
});

test('lets visitors switch between kiosk preview tabs', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee("tab = 'calendar'", false)
        ->assertSee("tab = 'routines'", false)
        ->assertSee("tab = 'lists'", false)
        ->assertSee("tab = 'meals'", false)
        ->assertSee('Piano lesson')
        ->assertSee('Weekend chores')
        ->assertSee('Birthday wishlist')
        ->assertSee('Meal plans and dinner ideas will live here.');
});

test('displays the privacy policy', function () {
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('<title>Privacy Policy - ' . config('app.name') . '</title>', false)
        ->assertSee('<h1', false)
        ->assertSee('Last updated November 29, 2026')
        ->assertSee('Crash reports are kept by NativeWatch for up to 90 days.')
        ->assertSee('is not directed to children under 13')
        ->assertSee('counts page views in the app at my.sunnyhome.app')
        ->assertDontSee('page views on our website')
        ->assertSee('href="/delete-account"', false)
        ->assertSee('href="/terms"', false);
});

test('explains how to delete an account', function () {
    $this->get('/delete-account')
        ->assertOk()
        ->assertSee('<title>Delete your account - ' . config('app.name') . '</title>', false)
        ->assertSee('Delete your SunnyHome account')
        ->assertSee('TechEnby')
        ->assertSeeInOrder(['Settings', 'Delete account', 'Delete my account'])
        ->assertSee('Bento, the service that keeps our mailing list')
        ->assertSee('https://my.sunnyhome.app/settings/profile')
        ->assertSee('mailto:andy@sunnyhome.app', false)
        ->assertSee('If you own a team other people use')
        ->assertSee('Make owner')
        ->assertSee('What we delete')
        ->assertSee('What we keep')
        ->assertSee('NativeWatch keeps them for up to 90 days')
        ->assertSee('href="/privacy"', false);
});

test('displays the terms of service', function () {
    $this->get('/terms')
        ->assertOk()
        ->assertSee('Terms of Service')
        ->assertSee('Last updated November 29, 2026')
        ->assertSee('href="/delete-account"', false)
        ->assertSee('href="/privacy"', false);
});

test('loads fathom in production when it is configured', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.fathom.site' => 'ABCDEFGH']);

    $this->get('/')
        ->assertOk()
        ->assertSee('<script src="https://cdn.usefathom.com/script.js" data-site="ABCDEFGH" defer></script>', false);
});

test('leaves analytics out when fathom is not configured', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.fathom.site' => null]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('usefathom.com', false)
        ->assertDontSee('bentonow.com', false);
});

test('serves fonts from the site, not a font service', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('fonts.googleapis.com', false)
        ->assertDontSee('fonts.bunny.net', false);
});
