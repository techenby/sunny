<?php

use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\SunnyOutbox;
use App\Http\Integrations\Sunny\SyncedKind;
use App\Models\Item;
use Native\Mobile\Events\Alert\ButtonPressed;
use Native\Mobile\Testing\Native;

beforeEach(fn () => seedSunnyData());

it('asks before deleting an item', function () {
    Native::visit('/inventory/8')
        ->tap('delete-item')
        ->assertNativeCalled('Dialog.Alert', fn (array $params): bool => $params['id'] === 'delete-item'
            && $params['message'] === '“Cordless drill” will be deleted for everyone on your team.')
        ->emitNative(ButtonPressed::class, ['index' => 0, 'label' => 'Cancel', 'id' => 'delete-item'])
        ->assertNoNavigation();

    expect(Item::find(8))->not->toBeNull()->and(app(LocalChanges::class)->hasUnsent(Item::class, 8))->toBeFalse();
});

it('deletes an item once confirmed', function () {
    Native::visit('/inventory/8')
        ->tap('delete-item')
        ->emitNative(ButtonPressed::class, ['index' => 1, 'label' => 'Delete', 'id' => 'delete-item'])
        ->assertWentBack();

    expect(Item::find(8))->toBeNull()
        ->and(Item::onlyTrashed()->find(8))->not->toBeNull()
        ->and(app(LocalChanges::class)->queued(Item::class, 8))->toBe(['error' => null]);
    Native::visit('/inventory/7')->assertDontSee('Cordless drill')->assertSee('Tape measure');
});

it('moves what was inside a deleted container out of every place, like Sunny does', function () {
    app(SunnyOutbox::class)->queue(SyncedKind::Items, 1, ['name' => 'Socket set', 'type' => 'item', 'parent_id' => 7], 9);

    Native::visit('/inventory/7')
        ->tap('delete-item')
        ->assertNativeCalled('Dialog.Alert', fn (array $params): bool => $params['message']
            === '“Tool chest” will be deleted for everyone on your team. The 2 things inside it will move to “Not in a place yet”.')
        ->emitNative(ButtonPressed::class, ['index' => 1, 'label' => 'Delete', 'id' => 'delete-item']);

    expect(Item::find(7))->toBeNull()
        ->and(Item::find(8)->parent_id)->toBeNull()
        ->and(Item::find(9)->parent_id)->toBeNull()
        ->and(app(LocalChanges::class)->queued(Item::class, 9))->toBe(['error' => null]);
    Native::visit('/inventory')->assertSee('Cordless drill')->assertSee('Socket set');
});

it('deletes an item that never reached Sunny without queueing anything', function () {
    $id = app(SunnyOutbox::class)->queue(SyncedKind::Items, 1, ['name' => 'Ladder', 'type' => 'item', 'parent_id' => 6]);

    Native::visit('/inventory/'.$id)
        ->tap('delete-item')
        ->emitNative(ButtonPressed::class, ['index' => 1, 'label' => 'Delete', 'id' => 'delete-item'])
        ->assertWentBack();

    expect(Item::withTrashed()->find($id))->toBeNull()->and(app(LocalChanges::class)->queued(Item::class, $id))->toBeNull();
});
