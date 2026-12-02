<?php

use App\Http\Integrations\Sunny\Requests\GetUserRequest;
use App\Http\Integrations\Sunny\Requests\SyncRequest;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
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

function serverUser(): array
{
    return ['data' => ['name' => 'Andy', 'email' => 'andy@example.com', 'email_verified_at' => '2026-01-01T00:00:00Z']];
}

it('runs the call and hands back its value', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Ok')
        ->assertSet('value', serverUser()['data'])
        ->assertNoNavigation();
});

it('says offline without calling when the phone knows it has no connection', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);
    Native::fakeBridge()->respondTo('Network.Status', ['connected' => false]);

    Native::test(ServerActionScreen::class)->call('run')->assertSet('outcome', 'Offline');

    Saloon::assertNotSent(GetUserRequest::class);
});

it('says offline when the server can’t be reached', function (): void {
    Saloon::fake([GetUserRequest::class => unreachableSunny()]);

    Native::test(ServerActionScreen::class)->call('run')->assertSet('outcome', 'Offline');
});

it('signs out and goes back to the start on a 401', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make([], 401)]);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Redirected')
        ->assertReplacedStackWith('/')
        ->assertNativeCalled('SecureStorage.Delete');

    expect(app(SunnyStore::class)->lastSyncedAt())->toBeNull();
});

it('goes back to the start without a saved login', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => '']);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Redirected')
        ->assertReplacedStackWith('/');

    Saloon::assertNotSent(GetUserRequest::class);
});

it('opens email verification when the server asks for it', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(['email_verification_required' => true], 423)]);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Redirected')
        ->assertReplacedWith('/verify-email');
});

it('says the login is locked when the keychain can’t be read', function (): void {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['status' => 'unavailable']);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Locked')
        ->assertSet('message', 'Unable to read your saved login. Unlock your device and try again.')
        ->assertNoNavigation();
});

it('turns a refusal into the screen’s wording, or the shared wording for common statuses', function (int $status, array $body, string $message): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make($body, $status)]);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Refused')
        ->assertSet('message', $message)
        ->assertNoNavigation();
})->with([
    'not allowed' => [403, [], 'You can’t do that in this team anymore.'],
    'the screen’s own status' => [404, [], 'It’s gone.'],
    'invalid' => [422, ['errors' => ['email' => ['That email is taken.']]], 'That email is taken.'],
    'invalid without a reason' => [422, [], 'The server couldn’t do it.'],
    'too many' => [429, [], 'Too many attempts. Please wait a minute and try again.'],
    'server error' => [500, [], 'The server couldn’t do it.'],
]);

it('says the server didn’t confirm a malformed or empty answer', function (MockResponse $response): void {
    Saloon::fake([GetUserRequest::class => $response]);

    Native::test(ServerActionScreen::class)
        ->call('run')
        ->assertSet('outcome', 'Unconfirmed')
        ->assertSet('message', 'The server didn’t confirm it.');
})->with([
    'malformed JSON' => fn () => MockResponse::make('{not json', 200),
    'no data' => fn () => MockResponse::make(['message' => 'ok'], 200),
]);

it('sends unsent changes first and carries on once they’re through', function (): void {
    Saloon::fake([SyncRequest::class => MockResponse::make([], 503), GetUserRequest::class => MockResponse::make(serverUser())]);

    Native::test(ServerActionScreen::class)
        ->set('unsent', [true, false])
        ->call('run')
        ->assertSet('outcome', 'Ok')
        ->assertSet('refreshed', 1);

    Saloon::assertSent(SyncRequest::class);
});

it('stops when unsent changes still can’t reach the server', function (): void {
    Saloon::fake([SyncRequest::class => MockResponse::make([], 503), GetUserRequest::class => MockResponse::make(serverUser())]);

    Native::test(ServerActionScreen::class)
        ->set('unsent', [true, true])
        ->call('run')
        ->assertSet('outcome', 'Unsent');

    Saloon::assertNotSent(GetUserRequest::class);
});

it('says offline when unsent changes can’t be sent for lack of a connection', function (): void {
    Saloon::fake([SyncRequest::class => unreachableSunny(), GetUserRequest::class => MockResponse::make(serverUser())]);

    Native::test(ServerActionScreen::class)
        ->set('unsent', [true, true])
        ->call('run')
        ->assertSet('outcome', 'Offline')
        ->assertSet('refreshed', 0);

    Saloon::assertNotSent(GetUserRequest::class);
});

it('leaves unsent changes to the background sync when asked not to flush', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);
    SunnySyncCoordinator::forgetDispatch();

    Native::test(ServerActionScreen::class)
        ->set('unsent', [true])
        ->set('flush', false)
        ->call('run')
        ->assertSet('outcome', 'Unsent')
        ->assertSet('refreshed', 0);

    Saloon::assertNothingSent();
});
