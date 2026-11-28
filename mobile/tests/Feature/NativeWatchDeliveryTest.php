<?php

use App\Http\Integrations\Sunny\Requests\SyncRequest;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Native\Mobile\AsyncTask;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;
use ZXN\NativeWatch\Core\Client;
use ZXN\NativeWatch\Core\Config;
use ZXN\NativeWatch\Core\Laravel\NativeWatch;

beforeEach(function () {
    seedSunnyData();

    $this->outbox = sys_get_temp_dir().'/sunny-nativewatch-'.uniqid();
    config(['nativewatch.key' => 'nw_test', 'nativewatch.require_consent' => false, 'nativewatch.outbox.path' => $this->outbox]);
    app()->forgetInstance(Config::class);
    app()->forgetInstance(Client::class);
    NativeWatch::clearResolvedInstances();

    Http::fake();
    NativeWatch::captureMessage('Something went wrong');
});

afterEach(fn () => File::deleteDirectory($this->outbox));

it('leaves queued reports alone while moving between screens and tapping', function () {
    Native::visit('/inventory/10')
        ->tap('item-move')
        ->tap('move-parent-11');

    Http::assertNothingSent();
    expect(NativeWatch::pending())->toBe(1);
});

it('sends queued reports when a background sync finishes', function () {
    AsyncTask::fake();
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
    Saloon::fake([SyncRequest::class => MockResponse::make([], 503)]);

    app(SunnySyncCoordinator::class)->dispatch();

    Http::assertSentCount(1);
    expect(NativeWatch::pending())->toBe(0);
});

it('sends queued reports when a scheduled sync runs, even with nothing to sync', function () {
    $this->artisan('sunny:sync')->assertSuccessful();

    Http::assertSentCount(1);
    expect(NativeWatch::pending())->toBe(0);
});
