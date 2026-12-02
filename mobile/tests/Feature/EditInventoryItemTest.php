<?php

use App\Enums\ItemType;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Requests\SaveRecordRequest;
use App\Models\Item;
use App\NativeComponents\EditInventoryItem;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;

beforeEach(fn () => seedSunnyData());

it('opens the edit screen from the item', function () {
    Native::visit('/inventory/8')
        ->tap('edit-item')
        ->assertNavigatedTo('/inventory/8/edit')
        ->follow()
        ->assertScreen(EditInventoryItem::class);
});

it('titles the edit screen with the kind, without repeating the item name', function (int $id, string $title) {
    Native::visit('/inventory/'.$id.'/edit')
        ->assertNavTitle($title);
})->with([
    'thing' => [8, 'Edit thing'],
    'storage' => [7, 'Edit storage'],
    'place' => [6, 'Edit place'],
]);

it('prefills the form from the item', function () {
    Native::visit('/inventory/8/edit')
        ->assertSet('name', 'Cordless drill')
        ->assertSet('type', ItemType::Item)
        ->assertSet('parentId', 7)
        ->assertSet('metadata', [
            ['key' => 'brand', 'value' => 'DeWalt'],
            ['key' => 'model', 'value' => 'DCD771'],
        ])
        ->assertSee('Save');
});

it('prefills a top-level item with no metadata', function () {
    Native::visit('/inventory/6/edit')
        ->assertSet('type', ItemType::Location)
        ->assertSet('parentId', null)
        ->assertSet('metadata', []);
});

it('does not offer the item or anything inside it as a destination', function () {
    expect(array_column(Native::visit('/inventory/6/edit')->get('parentChoices'), 'name'))->toBe([
        'Basement', 'Holiday decorations', 'Ornaments', 'String lights', 'Spare light bulbs',
        'Kitchen', 'Pantry', 'Basmati rice', 'Canned tomatoes', 'Olive oil',
    ]);
});

it('edits a field and keeps the rest intact', function () {
    Native::visit('/inventory/8/edit')
        ->input('edit-item-name', 'Hammer drill')
        ->tap('edit-item-parent')
        ->assertSet('parentBrowseId', 6)
        ->tap('edit-item-parent-choose')
        ->assertSet('name', 'Hammer drill')
        ->assertSet('parentId', 6)
        ->assertSet('metadataMap', ['brand' => 'DeWalt', 'model' => 'DCD771']);
});

it('refuses to update an item without a name', function () {
    Native::visit('/inventory/8/edit')
        ->input('edit-item-name', '   ')
        ->tap('edit-item-submit')
        ->assertNoNavigation()
        ->assertSee('Give it a name.');
});

it('keeps the item edit queued on the phone when Sunny rejects the session', function () {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
    Saloon::fake([SaveRecordRequest::class => MockResponse::make([], 401)]);

    Native::visit('/inventory/8/edit')
        ->tap('edit-item-submit')
        ->assertSet('error', '')
        ->assertWentBack();

    expect(app(LocalChanges::class)->queued(Item::class, 8))->toBe(['error' => null]);
});

it('explains when the item does not exist', function () {
    Native::visit('/inventory/999/edit')
        ->assertNavTitle('Edit thing')
        ->assertSee('Thing not found')
        ->assertMissingElement('outlined_text_input');
});

it('offers no edit action on an item that does not exist', function () {
    Native::visit('/inventory/999')
        ->assertMissingElement('top_bar_action');
});
