<?php

use App\Enums\ItemType;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Requests\SaveRecordRequest;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Models\Item;
use App\Models\Team;
use App\NativeComponents\CreateInventoryItem;
use Native\Mobile\Events\Camera\PhotoTaken;
use Native\Mobile\Events\Gallery\MediaSelected;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;

beforeEach(fn () => seedSunnyData());

it('opens the create screen from the inventory add menu with that kind chosen', function (string $label, ItemType $type) {
    Native::visit('/inventory')
        ->tap($label)
        ->assertNavigatedTo('/inventory/create')
        ->follow()
        ->assertScreen(CreateInventoryItem::class)
        ->assertSet('type', $type)
        ->assertNavTitle($label);
})->with([
    'thing' => ['Add a thing', ItemType::Item],
    'storage' => ['Add storage', ItemType::Bin],
    'place' => ['Add a place', ItemType::Location],
]);

it('starts as a thing when no kind was chosen, and retitles when the kind changes', function () {
    Native::visit('/inventory/create')
        ->assertSet('type', ItemType::Item)
        ->assertNavTitle('Add a thing')
        ->tap('create-item-type-location')
        ->assertNavTitle('Add a place');
});

it('labels the form with small nouns, keeping a question only where a noun would not explain the field', function () {
    Native::visit('/inventory/create')
        ->assertDontSee('What is it called?')
        ->assertElement('outlined_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-name' && $node['props']['label'] === 'Name')
        ->assertSee('Where does it go?')
        ->assertSee('Not in a place yet')
        ->assertSee('What kind is it?')
        ->assertSee('Add to inventory')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-type-item')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-type-bin')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-type-location')
        ->assertAccessible();
});

it('names the place it will save to on the button', function () {
    Native::visit('/inventory/create', data: ['parent' => 7])
        ->assertSee('Add to Tool chest');
});

it('offers every item as a destination, grouped by location then bin then item', function () {
    $screen = Native::visit('/inventory/create');

    expect(array_map(
        fn (array $choice): array => [$choice['name'], $choice['depth'], $choice['path']],
        $screen->get('parentChoices'),
    ))->toBe([
        ['Basement', 0, null],
        ['Holiday decorations', 1, 'Basement'],
        ['Ornaments', 2, 'Basement › Holiday decorations'],
        ['String lights', 2, 'Basement › Holiday decorations'],
        ['Spare light bulbs', 1, 'Basement'],
        ['Garage', 0, null],
        ['Tool chest', 1, 'Garage'],
        ['Cordless drill', 2, 'Garage › Tool chest'],
        ['Tape measure', 2, 'Garage › Tool chest'],
        ['Camping tent', 1, 'Garage'],
        ['Kitchen', 0, null],
        ['Pantry', 1, 'Kitchen'],
        ['Basmati rice', 2, 'Kitchen › Pantry'],
        ['Canned tomatoes', 2, 'Kitchen › Pantry'],
        ['Olive oil', 2, 'Kitchen › Pantry'],
    ])
        ->and(array_column($screen->get('parentPickerRows'), 'name'))
        ->toBe(['Basement', 'Garage', 'Kitchen']);
});

it('only builds the destination rows while the picker is open', function () {
    Native::visit('/inventory/create')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-parent-6')
        ->tap('create-item-parent')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-parent-6');
});

it('browses into a location and chooses it', function () {
    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->tap('create-item-parent')
        ->assertSet('showParentPicker', true)
        ->tap('create-item-parent-6')
        ->assertSet('parentBrowseId', 6)
        ->assertSet('showParentPicker', true)
        ->assertSee('Put it in Garage')
        ->tap('create-item-parent-choose')
        ->assertSet('name', 'Sleeping bag')
        ->assertSet('parentId', 6)
        ->assertSet('showParentPicker', false)
        ->assertSee('Garage');
});

it('opens storage, lists loose things on one line, and only chooses with the button', function () {
    $screen = Native::visit('/inventory/create')
        ->tap('create-item-parent')
        ->tap('create-item-parent-6');

    expect(array_column($screen->get('parentPickerRows'), 'name'))->toBe(['Tool chest', 'Camping tent']);

    $screen->assertSee('Also here: Camping tent')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-parent-10')
        ->tap('create-item-parent-7')
        ->assertSet('parentBrowseId', 7)
        ->assertSet('parentId', null)
        ->assertSee('Here: Cordless drill, Tape measure')
        ->tap('create-item-parent-choose')
        ->assertSet('parentId', 7)
        ->assertSee('in Garage');
});

it('reopens beside the choice and walks back up with the breadcrumbs', function () {
    Native::visit('/inventory/create')
        ->set('parentId', 7)
        ->tap('create-item-parent')
        ->assertSet('parentBrowseId', 6)
        ->tap('create-item-parent-7')
        ->tap('create-item-parent-crumb-6')
        ->assertSet('parentBrowseId', 6)
        ->tap('create-item-parent-crumb-home')
        ->assertSet('parentBrowseId', null);
});

it('moves the item back to the top level', function () {
    Native::visit('/inventory/create')
        ->set('parentId', 7)
        ->tap('create-item-parent')
        ->tap('create-item-parent-crumb-home')
        ->assertSee('Don’t put it in a place yet')
        ->tap('create-item-parent-choose')
        ->assertSet('parentId', null);
});

it('searches destinations at any depth and shows where each match lives', function () {
    $screen = Native::visit('/inventory/create')
        ->tap('create-item-parent')
        ->set('parentSearch', 'ch');

    expect(array_map(fn (array $choice): array => [$choice['name'], $choice['path']], $screen->get('parentPickerRows')))
        ->toBe([['Tool chest', 'Garage'], ['Kitchen', null]]);

    $screen->assertSee('In Garage')
        ->assertMissingElement('button', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-parent-choose')
        ->tap('create-item-parent-7')
        ->assertSet('parentId', 7)
        ->tap('create-item-parent')
        ->set('parentSearch', 'sleeping bag')
        ->assertSee('Nothing called “sleeping bag”');
});

it('closes the destination picker when dismissed without changing the choice', function () {
    Native::visit('/inventory/create')
        ->tap('create-item-parent')
        ->dismissSheet('create-item-parent-picker')
        ->assertSet('showParentPicker', false)
        ->assertSet('parentId', null);
});

it('calls the top level Home when adding a place', function () {
    Native::visit('/inventory/create')
        ->tap('create-item-type-location')
        ->assertDontSee('Not in a place yet')
        ->tap('create-item-parent')
        ->assertSee('Put it with the places in your home');
});

it('starts as a thing and switches kind with a tap', function () {
    Native::visit('/inventory/create')
        ->assertSet('type', ItemType::Item)
        ->tap('create-item-type-location')
        ->assertSet('type', ItemType::Location)
        ->tap('create-item-type-bin')
        ->assertSet('type', ItemType::Bin);
});

it('labels the camera and library buttons', function (string $platform, string $iconName) {
    Native::visit('/inventory/create', platform: $platform)
        ->assertElement('icon', fn (array $node): bool => ($node['props']['name'] ?? null) === $iconName)
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-camera')
        ->assertSee('Take photo')
        ->assertSee('Choose photo');
})->with([
    'ios' => ['ios', 'camera'],
    'android' => ['android', 'photo_camera'],
]);

it('asks the camera for a photo', function () {
    Native::fakeBridge();

    Native::visit('/inventory/create')
        ->tap('create-item-photo-camera')
        ->assertNativeCalled('Camera.GetPhoto');
});

it('asks the gallery for as many images as there is room for', function () {
    Native::fakeBridge();

    Native::visit('/inventory/create')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/captured.jpg'])
        ->tap('create-item-photo-library')
        ->assertNativeCalled('Camera.PickMedia', fn (array $params): bool => ($params['mediaType'] ?? null) === 'image'
            && ($params['multiple'] ?? null) === true
            && ($params['maxItems'] ?? null) === 9);
});

it('lists captured photos and lets one be removed', function () {
    Native::visit('/inventory/create')
        ->assertMissingElement('image')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/front.jpg'])
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/back.jpg'])
        ->assertElement('image', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-0'
            && ($node['props']['src'] ?? null) === '/tmp/front.jpg')
        ->assertElement('image', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-1'
            && ($node['props']['src'] ?? null) === '/tmp/back.jpg')
        ->assertSee('Main photo')
        ->tap('create-item-photo-0-remove')
        ->assertElement('image', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-0'
            && ($node['props']['src'] ?? null) === '/tmp/back.jpg')
        ->assertMissingElement('image', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-1');
});

it('puts each photo’s actions in one menu, offering only the moves it can make', function () {
    $menu = function (array $node, string $ref) use (&$menu): ?array {
        if (($node['ref'] ?? null) === $ref) {
            return collect($node['children'])->where('type', 'top_bar_action')->map(fn (array $action): array => [$action['props']['label'], $action['props']['destructive'] ?? false])->values()->all();
        }

        foreach ($node['children'] ?? [] as $child) {
            if (($found = $menu($child, $ref)) !== null) {
                return $found;
            }
        }

        return null;
    };

    $tree = Native::visit('/inventory/create')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/front.jpg'])
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/back.jpg'])
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/scratch.jpg'])
        ->assertAccessible()
        ->tree();

    expect($menu($tree, 'create-item-photo-0-more'))->toBe([['Move down', false], ['Delete photo', true]])
        ->and($menu($tree, 'create-item-photo-1-more'))->toBe([['Make main photo', false], ['Move up', false], ['Move down', false], ['Delete photo', true]])
        ->and($menu($tree, 'create-item-photo-2-more'))->toBe([['Make main photo', false], ['Move up', false], ['Delete photo', true]]);
});

it('reorders photos with taps', function () {
    $screen = Native::visit('/inventory/create')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/front.jpg'])
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/back.jpg'])
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/scratch.jpg'])
        ->tap('create-item-photo-2-primary');

    expect(array_column($screen->get('photos'), 'path'))->toBe(['/tmp/scratch.jpg', '/tmp/front.jpg', '/tmp/back.jpg']);

    $screen->tap('create-item-photo-0-down');
    expect(array_column($screen->get('photos'), 'path'))->toBe(['/tmp/front.jpg', '/tmp/scratch.jpg', '/tmp/back.jpg']);

    $screen->tap('create-item-photo-2-up')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-0-up')
        ->call('movePhotoUp', 0);
    expect(array_column($screen->get('photos'), 'path'))->toBe(['/tmp/front.jpg', '/tmp/back.jpg', '/tmp/scratch.jpg']);
});

it('adds every file a gallery selection hands back', function () {
    $screen = Native::visit('/inventory/create')
        ->emitNative(MediaSelected::class, [
            'success' => true,
            'files' => [
                ['path' => '/tmp/gallery_selected_1.jpg', 'mimeType' => 'image/jpeg'],
                ['path' => '/tmp/gallery_selected_2.jpg', 'mimeType' => 'image/jpeg'],
            ],
        ]);

    expect(array_column($screen->get('photos'), 'path'))->toBe(['/tmp/gallery_selected_1.jpg', '/tmp/gallery_selected_2.jpg']);
});

it('keeps the photos when a gallery selection fails or is cancelled', function () {
    $screen = Native::visit('/inventory/create')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/captured.jpg'])
        ->emitNative(MediaSelected::class, ['success' => false, 'files' => []]);

    expect(array_column($screen->get('photos'), 'path'))->toBe(['/tmp/captured.jpg']);
});

it('stops adding photos at ten', function () {
    $screen = Native::visit('/inventory/create')
        ->emitNative(MediaSelected::class, [
            'success' => true,
            'files' => array_map(fn (int $number): array => ['path' => "/tmp/photo-{$number}.jpg"], range(1, 11)),
        ])
        ->assertSet('error', 'You can add up to 10 photos.')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-item-photo-camera')
        ->assertSee('That’s the most photos it can have.');

    expect($screen->get('photos'))->toHaveCount(10);
});

it('gives every tappable control at least a 48dp touch target', function () {
    $harness = Native::visit('/inventory/create')
        ->tap('metadata-add')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/front.jpg'])
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/back.jpg'])
        ->tap('create-item-parent');

    $undersized = [];

    $walk = function (array $node) use (&$walk, &$undersized): void {
        $type = $node['type'] ?? '';

        if (in_array($type, ['button', 'pressable'], true)) {
            // Buttons without an explicit height fall back to the renderer's
            // size metrics: only `lg` clears 48dp (sm is 32, md is 36). A
            // minimum height counts too, so controls can grow with Dynamic Type.
            $height = $node['layout']['height'] ?? $node['layout']['min_height'] ?? null;
            $tallEnough = $height === null
                ? ($node['props']['size'] ?? null) === 'lg'
                : $height >= 48;

            if (! $tallEnough) {
                $undersized[] = ($node['ref'] ?? $type).' ('.($height ?? 'size='.($node['props']['size'] ?? '?')).')';
            }
        }

        foreach ($node['children'] ?? [] as $child) {
            $walk($child);
        }
    };

    $walk($harness->tree());

    expect($undersized)->toBe([]);
});

it('adds, fills, and removes metadata fields', function () {
    Native::visit('/inventory/create')
        ->assertMissingElement('outlined_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'metadata-key-0')
        ->tap('metadata-add')
        ->tap('metadata-add')
        ->input('metadata-key-0', 'capacity')
        ->input('metadata-value-0', '4 people')
        ->input('metadata-key-1', 'brand')
        ->input('metadata-value-1', 'REI')
        ->assertSet('metadata', [
            ['key' => 'capacity', 'value' => '4 people'],
            ['key' => 'brand', 'value' => 'REI'],
        ])
        ->tap('metadata-remove-0')
        ->assertSet('metadata', [['key' => 'brand', 'value' => 'REI']])
        ->assertMissingElement('outlined_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'metadata-key-1');
});

it('ignores a late metadata edit for a row that was already removed', function () {
    Native::visit('/inventory/create')
        ->tap('metadata-add')
        ->input('metadata-key-0', 'brand')
        ->tap('metadata-remove-0')
        ->call('setMetadataKey', 0, 'stale')
        ->call('setMetadataValue', 0, 'stale')
        ->assertSet('metadata', [])
        ->set('name', 'Tent')
        ->tap('create-item-submit')
        ->assertDontSee('Undefined array key');
});

it('collapses the metadata pairs into the shape the item model stores', function () {
    Native::visit('/inventory/create')
        ->set('metadata', [
            ['key' => ' capacity ', 'value' => '4 people'],
            ['key' => '', 'value' => 'orphaned'],
        ])
        ->assertSet('metadataMap', ['capacity' => '4 people'])
        ->set('metadata', [])
        ->assertSet('metadataMap', null);
});

it('refuses to save metadata with duplicate keys', function () {
    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->set('metadata', [
            ['key' => 'size', 'value' => 'Long'],
            ['key' => 'size', 'value' => 'Regular'],
        ])
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('Each detail needs a different name.');
});

it('refuses to save a metadata key with no value', function () {
    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->set('metadata', [['key' => 'size', 'value' => '']])
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('Fill in every detail, or remove the empty ones.');
});

it('refuses to save a detail value with no name', function () {
    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->set('metadata', [['key' => '  ', 'value' => 'Long']])
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('Give every detail a name, or remove the empty ones.');
});

it('refuses to save more than 50 details', function () {
    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->set('metadata', collect(range(1, 51))->map(fn (int $n): array => ['key' => "detail {$n}", 'value' => 'yes'])->all())
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('An item can have at most 50 details.');
});

it('refuses to save a detail name or value over 255 characters', function (array $pair) {
    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->set('metadata', [$pair])
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('Each detail name and value can be at most 255 characters.');
})->with([
    'name' => [['key' => str_repeat('a', 256), 'value' => 'Long']],
    'value' => [['key' => 'size', 'value' => str_repeat('a', 256)]],
]);

it('refuses a place from another team', function () {
    Team::create(['id' => 2, 'server' => SunnyStore::server(), 'name' => 'Work', 'slug' => 'work']);
    Item::create([...Item::find(6)->toArray(), 'id' => 90, 'team_id' => 2, 'name' => 'Office']);

    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->set('parentId', 90)
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('That place isn’t in this team.');
});

it('refuses to save an item without a name', function () {
    Native::visit('/inventory/create')
        ->input('create-item-name', '   ')
        ->tap('create-item-submit')
        ->assertNoNavigation()
        ->assertSee('Give it a name.');
});

it('keeps the new item queued on the phone when Sunny rejects the session', function () {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
    Saloon::fake([SaveRecordRequest::class => MockResponse::make([], 401)]);

    Native::visit('/inventory/create')
        ->input('create-item-name', 'Sleeping bag')
        ->tap('create-item-submit')
        ->assertSet('error', '')
        ->assertReplacedWith('/inventory/-1');

    expect(app(LocalChanges::class)->queued(Item::class, -1))->toBe(['error' => null]);
});

it('keeps nothing when a photo can’t be kept, and saves once the photo is removed', function () {
    $screen = Native::visit('/inventory/create')
        ->set('name', 'Hammer')
        ->emitNative(PhotoTaken::class, ['path' => '/tmp/cleared-by-the-system.jpg'])
        ->tap('create-item-submit')
        ->assertSet('error', 'Choose the photo again; its file is no longer available.')
        ->assertNoNavigation();

    expect(Item::where('name', 'Hammer')->exists())->toBeFalse();

    $screen->tap('create-item-photo-0-remove')->tap('create-item-submit')->assertReplacedWith('/inventory/-1');

    expect(Item::find(-1)->name)->toBe('Hammer');
});
