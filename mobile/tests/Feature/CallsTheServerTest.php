<?php

use App\Http\Integrations\Sunny\Requests\GetUserRequest;
use App\Http\Integrations\Sunny\SunnyStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;
use Tests\Fixtures\ServerActionScreen;

beforeEach(function (): void {
    View::addLocation(base_path('tests/Fixtures/views'));
    seedSunnyData();
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
});

it('replaces the whole stack with the start when the session has ended', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make([], 401)]);

    Native::test(ServerActionScreen::class)->call('run')->assertReplacedStackWith('/');
});

it('marks the email as unverified and opens email verification when the server asks for it', function (): void {
    DB::table('sunny_accounts')->updateOrInsert(['server' => SunnyStore::server()], ['user_id' => 7, 'name' => 'Andy', 'email' => 'andy@example.com', 'email_verified_at' => now()]);
    Saloon::fake([GetUserRequest::class => MockResponse::make(['email_verification_required' => true], 423)]);

    Native::test(ServerActionScreen::class)->call('run')->assertReplacedWith('/verify-email');

    expect(app(SunnyStore::class)->needsEmailVerification())->toBeTrue();
});

it('stays put otherwise', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make([], 500)]);

    Native::test(ServerActionScreen::class)->call('run')->assertNoNavigation();
});
