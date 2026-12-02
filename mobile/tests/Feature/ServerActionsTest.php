<?php

use App\Http\Integrations\Sunny\Requests\GetUserRequest;
use App\Http\Integrations\Sunny\Requests\SyncRequest;
use App\Http\Integrations\Sunny\ServerActions;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;
use App\Http\Integrations\Sunny\SunnyAuth;
use App\Http\Integrations\Sunny\SunnyStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Facades\Saloon;

beforeEach(function (): void {
    seedSunnyData();
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
});

function serverUser(): array
{
    return ['data' => ['name' => 'Andy', 'email' => 'andy@example.com', 'email_verified_at' => '2026-01-01T00:00:00Z']];
}

/**
 * @param  list<bool>|null  $hasUnsent
 */
function runServerAction(?Closure $call = null, ?array $hasUnsent = null, bool $flush = true, int &$refreshed = 0): ServerResult
{
    return app(ServerActions::class)->run(
        $call ?? fn () => app(SunnyAuth::class)->authenticatedConnector()->send(new GetUserRequest)->json('data'),
        hasUnsent: $hasUnsent === null ? null : function () use (&$hasUnsent): bool {
            return (bool) array_shift($hasUnsent);
        },
        flush: $flush,
        refresh: function () use (&$refreshed): void {
            $refreshed++;
        },
    );
}

function serverMessage(ServerResult $result): string
{
    return $result->message('The server couldn’t do it.', [404 => 'It’s gone.'], unconfirmed: 'The server didn’t confirm it.');
}

it('runs the call and hands back its value', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);

    $result = runServerAction();

    expect($result->outcome)->toBe(ServerOutcome::Ok)
        ->and($result->value)->toBe(serverUser()['data'])
        ->and($result->redirectTo)->toBeNull();
});

it('hands back a call that returns nothing as done', function (): void {
    expect(runServerAction(fn () => null))->outcome->toBe(ServerOutcome::Ok)->value->toBeNull();
});

it('says offline without calling when the phone knows it has no connection', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);
    Native::fakeBridge()->respondTo('Network.Status', ['connected' => false]);

    expect(runServerAction()->outcome)->toBe(ServerOutcome::Offline);
    Saloon::assertNotSent(GetUserRequest::class);
});

it('says offline when the server can’t be reached', function (): void {
    Saloon::fake([GetUserRequest::class => unreachableSunny()]);

    expect(runServerAction()->outcome)->toBe(ServerOutcome::Offline);
});

it('ends the session and points to the start on a 401', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make([], 401)]);

    expect(runServerAction())->outcome->toBe(ServerOutcome::Redirected)->redirectTo->toBe('/')
        ->and(app(SunnyStore::class)->lastSyncedAt())->toBeNull();
    Native::fakeBridge()->assertCalled('SecureStorage.Delete');
});

it('ends the session and points to the start without a saved login', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => '']);

    expect(runServerAction())->outcome->toBe(ServerOutcome::Redirected)->redirectTo->toBe('/')
        ->and(app(SunnyStore::class)->lastSyncedAt())->toBeNull();
    Saloon::assertNotSent(GetUserRequest::class);
});

it('points to email verification when the server asks for it', function (): void {
    DB::table('sunny_accounts')->updateOrInsert(['server' => SunnyStore::server()], ['user_id' => 7, 'name' => 'Andy', 'email' => 'andy@example.com', 'email_verified_at' => now()]);
    Saloon::fake([GetUserRequest::class => MockResponse::make(['email_verification_required' => true], 423)]);

    expect(runServerAction())->outcome->toBe(ServerOutcome::Redirected)->redirectTo->toBe('/verify-email')
        ->and(app(SunnyStore::class)->needsEmailVerification())->toBeTrue()
        ->and(app(SunnyStore::class)->lastSyncedAt())->not->toBeNull();
});

it('says the login is locked when the keychain can’t be read', function (): void {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['status' => 'unavailable']);

    $result = runServerAction();

    expect($result->outcome)->toBe(ServerOutcome::Locked)
        ->and(serverMessage($result))->toBe('Unable to read your saved login. Unlock your device and try again.');
});

it('turns a refusal into the screen’s wording, or the shared wording for too many attempts', function (int $status, string $message): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(['errors' => ['email' => ['That email is taken.']]], $status)]);

    $result = runServerAction();

    expect($result->outcome)->toBe(ServerOutcome::Refused)
        ->and($result->status())->toBe($status)
        ->and(serverMessage($result))->toBe($message);
})->with([
    'the screen’s own status' => [404, 'It’s gone.'],
    'too many' => [429, 'Too many attempts. Please wait a minute and try again.'],
    'anything else' => [403, 'The server couldn’t do it.'],
    'invalid' => [422, 'The server couldn’t do it.'],
]);

it('words a refused team action with the team’s own reasons', function (int $status, array $body, string $message): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make($body, $status)]);

    expect(runServerAction()->teamMessage('The server couldn’t do it.'))->toBe($message);
})->with([
    'not allowed' => [403, [], 'You can’t do that in this team anymore.'],
    'invalid' => [422, ['errors' => ['email' => ['That email is taken.']]], 'That email is taken.'],
    'invalid without a reason' => [422, [], 'The server couldn’t do it.'],
    'too many' => [429, [], 'Too many attempts. Please wait a minute and try again.'],
    'server error' => [500, [], 'The server couldn’t do it.'],
]);

it('picks out the errors for the fields a screen shows', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(['errors' => ['email' => ['That email is taken.', 'Too long.'], 'team' => ['No.']]], 422)]);

    $result = runServerAction();

    expect($result->fieldErrors(['name', 'email']))->toBe(['email' => 'That email is taken.'])
        ->and($result->firstError('team'))->toBe('No.')
        ->and($result->firstError('name'))->toBeNull();
});

it('says the server didn’t confirm an answer it can’t trust', function (string $answer): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make('{not json', 200)]);

    $result = runServerAction(match ($answer) {
        'malformed JSON' => fn () => app(SunnyAuth::class)->authenticatedConnector()->send(new GetUserRequest)->json('data'),
        'not confirmed' => fn () => throw new UnexpectedValueException('No such recipe.'),
        'fails validation' => fn () => Validator::make(['data' => ['id' => 'nine']], ['data.id' => ['required', 'integer']])->validate(),
    });

    expect($result->outcome)->toBe(ServerOutcome::Unconfirmed)
        ->and(serverMessage($result))->toBe('The server didn’t confirm it.');
})->with(['malformed JSON', 'not confirmed', 'fails validation']);

it('sends unsent changes first and carries on once they’re through', function (): void {
    Saloon::fake([SyncRequest::class => MockResponse::make([], 503), GetUserRequest::class => MockResponse::make(serverUser())]);
    $refreshed = 0;

    expect(runServerAction(hasUnsent: [true, false], refreshed: $refreshed)->outcome)->toBe(ServerOutcome::Ok)
        ->and($refreshed)->toBe(1);
    Saloon::assertSent(SyncRequest::class);
});

it('stops when unsent changes still can’t reach the server', function (): void {
    Saloon::fake([SyncRequest::class => MockResponse::make([], 503), GetUserRequest::class => MockResponse::make(serverUser())]);

    expect(runServerAction(hasUnsent: [true, true])->outcome)->toBe(ServerOutcome::Unsent);
    Saloon::assertNotSent(GetUserRequest::class);
});

it('says offline when unsent changes can’t be sent for lack of a connection', function (): void {
    Saloon::fake([SyncRequest::class => unreachableSunny(), GetUserRequest::class => MockResponse::make(serverUser())]);
    $refreshed = 0;

    expect(runServerAction(hasUnsent: [true, true], refreshed: $refreshed)->outcome)->toBe(ServerOutcome::Offline)
        ->and($refreshed)->toBe(0);
    Saloon::assertNotSent(GetUserRequest::class);
});

it('leaves unsent changes to the background sync when asked not to flush', function (): void {
    Saloon::fake([GetUserRequest::class => MockResponse::make(serverUser())]);
    $refreshed = 0;

    expect(runServerAction(hasUnsent: [true], flush: false, refreshed: $refreshed)->outcome)->toBe(ServerOutcome::Unsent)
        ->and($refreshed)->toBe(0);
    Saloon::assertNothingSent();
});
