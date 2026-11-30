<?php

beforeEach(function () {
    config(['sunny.app_url' => 'https://my.sunnyhome.app']);
});

test('sends printed qr labels and shared recipes to the app for good', function (string $path) {
    $this->get($path)->assertStatus(301)->assertRedirect('https://my.sunnyhome.app' . $path);
})->with([
    '/i/01JABCDEF',
    '/recipes/shared/abc123',
]);

test('keeps the method when something posts to an app path', function () {
    $this->post('/mcp', ['jsonrpc' => '2.0'])->assertStatus(307)->assertRedirect('https://my.sunnyhome.app/mcp');
    $this->post('/i/01JABCDEF')->assertStatus(308);
});

test('sends app pages to the app and keeps the query string', function (string $path) {
    $this->get($path)->assertStatus(302)->assertRedirect('https://my.sunnyhome.app' . $path);
})->with([
    '/login?redirect=1',
    '/register',
    '/reset-password/token?email=a%40b.c',
    '/settings/profile',
    '/docs/users/recipes',
    '/oauth/authorize?client_id=1',
    '/.well-known/oauth-authorization-server',
]);

test('sends paths the site does not have to the app, like team pages', function () {
    $this->get('/acme-household/dashboard')->assertStatus(302)->assertRedirect('https://my.sunnyhome.app/acme-household/dashboard');
});

test('leaves site pages and the control panel alone', function () {
    $this->get('/privacy')->assertOk();
    $this->get('/cp')->assertRedirect('/cp/auth/login');
});

test('the static home page sends any other path to the app', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee("location.replace('https:\/\/my.sunnyhome.app' + location.pathname + location.search + location.hash)", false);
});

test('only the home page and the not found page carry the redirect script', function () {
    $this->get('/privacy')->assertOk()->assertDontSee('location.replace', false);
    $this->get('/alternatives/maple')->assertOk()->assertDontSee('location.replace', false);
});

test('claims the printed label and shared recipe links for the iPhone app', function () {
    $association = json_decode(file_get_contents(public_path('.well-known/apple-app-site-association')), true, flags: JSON_THROW_ON_ERROR);

    expect($association['applinks']['details'][0])
        ->appIDs->toBe(['9R65F2QT3W.com.techenby.sunnyhome'])
        ->components->toBe([['/' => '/i/*'], ['/' => '/recipes/shared/*']]);
});
