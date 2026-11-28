<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Native\Mobile\Testing\Native;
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
