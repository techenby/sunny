<?php

use App\Support\NameSuggestions;
use Illuminate\Support\Facades\Storage;
use Native\Mobile\Testing\Native;

beforeEach(function () {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => '']);
    Storage::fake();
    seedSunnyData();
});

it('starts with name suggestions off on a fresh install', function () {
    Native::fakeBridge()->respondTo('ItemScanner.Availability', ['available' => true, 'reason' => null]);

    expect(app(NameSuggestions::class)->enabled())->toBeFalse();

    Native::visit('/preferences', platform: 'ios')
        ->assertSee('Suggest names from photos')
        ->assertSee('Name suggestions in Bulk add use Apple Intelligence on this iPhone. Photos stay on this iPhone for identification. Off unless you turn it on.')
        ->assertElement('toggle', fn (array $node): bool => ($node['ref'] ?? null) === 'name-suggestions-toggle' && $node['props']['value'] === false)
        ->assertAccessible();
});

it('turns name suggestions on and off from Settings', function () {
    Native::fakeBridge()->respondTo('ItemScanner.Availability', ['available' => true, 'reason' => null]);

    $screen = Native::visit('/preferences')
        ->toggle('setNameSuggestions', true)
        ->assertSet('suggestNames', true);

    expect(app(NameSuggestions::class)->enabled())->toBeTrue();

    $screen->toggle('setNameSuggestions', false)
        ->assertSet('suggestNames', false);

    expect(app(NameSuggestions::class)->enabled())->toBeFalse();
});

it('hides the setting where name suggestions cannot run', function (array $availability) {
    Native::fakeBridge()->respondTo('ItemScanner.Availability', $availability);
    app(NameSuggestions::class)->turn(true);

    Native::visit('/preferences')
        ->assertSet('canSuggestNames', false)
        ->assertDontSee('Suggest names from photos')
        ->assertMissingElement('toggle', fn (array $node): bool => ($node['ref'] ?? null) === 'name-suggestions-toggle');

    expect(app(NameSuggestions::class)->enabled())->toBeFalse();
})->with([
    'older iOS or a build without it' => [['available' => false, 'reason' => 'unsupportedOS']],
    'Apple Intelligence off' => [['available' => false, 'reason' => 'appleIntelligenceNotEnabled']],
]);
