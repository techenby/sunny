<?php

use App\Http\Integrations\Sunny\Requests\GetUserRequest;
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

it('opens email verification when the server asks for it', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(['email_verification_required' => true], 423)]);

    Native::test(ServerActionScreen::class)->call('run')->assertReplacedWith('/verify-email');
});

it('stays put otherwise', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make([], 500)]);

    Native::test(ServerActionScreen::class)->call('run')->assertNoNavigation();
});
