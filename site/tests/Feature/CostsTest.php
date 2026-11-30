<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->path = storage_path('framework/testing/cloud-costs.json');

    File::ensureDirectoryExists(dirname($this->path));

    config([
        'sunny.costs.path' => $this->path,
        'sunny.costs.services' => ['Domain' => 125, 'Monitoring' => null],
    ]);
});

afterEach(function () {
    File::delete($this->path);
});

test('shows cloud costs, filled in services, and the total', function () {
    File::put($this->path, json_encode([
        'period' => ['from' => 'Aug 24', 'to' => 'Sep 23'],
        'synced_at' => '2026-10-25T12:00:00+00:00',
        'items' => ['App servers' => 756, 'Database' => 899, 'Cache' => 0],
    ]));

    $this->get('/costs')
        ->assertOk()
        ->assertSee('<title>What it costs - ' . config('app.name') . '</title>', false)
        ->assertSee('What it costs to run SunnyHome')
        ->assertSee('SunnyHome has no ads and never sells your data')
        ->assertSee('Laravel Cloud: App servers')
        ->assertSee('$7.56')
        ->assertSee('$8.99')
        ->assertDontSee('Laravel Cloud: Cache')
        ->assertSee('Domain')
        ->assertDontSee('Monitoring')
        ->assertSee('$17.80')
        ->assertSee('Aug 24 to Sep 23')
        ->assertSee(config('sunny.sponsor_url'));
});

test('works before the first sync', function () {
    $this->get('/costs')
        ->assertOk()
        ->assertSee('$1.25')
        ->assertDontSee('billing period');
});
