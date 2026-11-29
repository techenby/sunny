<?php

use App\Enums\ChecklistType;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

test('renders successfully', function () {
    $user = User::factory()->create();
    $list = Checklist::factory()->for($user->currentTeam)->create();

    actingAs($user)
        ->get(route('lists.show', $list))
        ->assertOk();

    Livewire::actingAs($user)
        ->test('pages::lists.show', ['checklist' => $list])
        ->assertOk();
})->group('smoke');

describe('authorization', function () {
    test('another team cannot open it', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->create();

        actingAs($user)
            ->get(route('lists.show', $list))
            ->assertForbidden();
    });

    test('will not touch an item from another list', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $other = ChecklistItem::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('setItemCompleted', $other->id, true)
            ->assertNotFound();

        expect($other->fresh())->isCompleted()->toBeFalse();
    });

    test('will not edit an item from another list', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $other = ChecklistItem::factory()->create(['name' => 'Rum']);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('editingItemId', $other->id)
            ->set('editingName', 'Meat')
            ->call('updateItem')
            ->assertNotFound();

        expect($other->fresh()->name)->toBe('Rum');
    });
});

describe('form validation', function () {
    test('an item name longer than the column is rejected', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', str_repeat('a', 256))
            ->call('addItem')
            ->assertHasErrors(['newItem' => 'max']);

        expect($list->items())->count()->toBe(0);
    });

    test('an item name at the limit is accepted', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', str_repeat('a', 255))
            ->call('addItem')
            ->assertHasNoErrors();

        expect($list->items())->count()->toBe(1);
    });

    test('a blank item is ignored without erroring', function (string $name) {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', $name)
            ->call('addItem')
            ->assertHasNoErrors();

        expect($list->items())->count()->toBe(0);
    })->with(['', '   ']);

    test('a link that is not an http or https url is rejected', function (string $url) {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create(['type' => ChecklistType::Wishlist]);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', 'Travel Charger')
            ->set('newItemUrl', $url)
            ->call('addItem')
            ->assertHasErrors(['newItemUrl' => 'url']);

        expect($list->items())->count()->toBe(0);
    })->with(['not a link', 'javascript:alert(1)']);

    test('surrounding whitespace is trimmed off an item', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', '  Oat milk  ')
            ->call('addItem');

        expect($list->items()->sole()->name)->toBe('Oat milk');
    });

    test('an edited item name is required and at most 255 characters', function (string $name, string $rule) {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $item = ChecklistItem::factory()->for($list)->create(['name' => 'Oat milk']);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $item->id)
            ->set('editingName', $name)
            ->call('updateItem')
            ->assertHasErrors(['editingName' => $rule])
            ->assertSet('editingItemId', $item->id);

        expect($item->fresh()->name)->toBe('Oat milk');
    })->with([
        'blank' => ['   ', 'required'],
        'too long' => [str_repeat('a', 256), 'max'],
    ]);
});

describe('crud and actions', function () {
    test('adds items in order', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', 'Oat milk')
            ->call('addItem')
            ->assertSet('newItem', '')
            ->set('newItem', 'Coffee')
            ->call('addItem');

        expect($list->items()->pluck('name')->all())->toBe(['Oat milk', 'Coffee']);
    });

    test('adds a wish list item with a link and shows it', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create(['type' => ChecklistType::Wishlist]);
        $url = 'https://www.anker.com/products/a140a-100w-4-in-1-global-travel-charger?variant=46551580606614';

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', 'Travel Charger')
            ->set('newItemUrl', "  {$url}  ")
            ->call('addItem')
            ->assertHasNoErrors()
            ->assertSet('newItemUrl', '')
            ->assertSeeHtml('href="' . e($url) . '"');

        expect($list->items()->sole())
            ->name->toBe('Travel Charger')
            ->url->toBe($url);
    });

    test('adds an item without a link', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create(['type' => ChecklistType::Wishlist]);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->set('newItem', 'Socks')
            ->call('addItem')
            ->assertHasNoErrors();

        expect($list->items()->sole()->url)->toBeNull();
    });

    test('checks an item and records who did it, and a repeated tap keeps it checked', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $item = ChecklistItem::factory()->for($list)->create();

        $page = Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->assertSeeHtml("setItemCompleted({$item->id}, true)")
            ->call('setItemCompleted', $item->id, true)
            ->call('setItemCompleted', $item->id, true)
            ->assertSeeHtml("setItemCompleted({$item->id}, false)");

        expect($item->fresh())
            ->isCompleted()->toBeTrue()
            ->completed_by->toBe($user->id);

        $page->call('setItemCompleted', $item->id, false);

        expect($item->fresh()->isCompleted())->toBeFalse();
    });

    test('renames an item without changing whether it is checked', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $item = ChecklistItem::factory()->for($list)->completed()->create(['name' => 'Oat milk']);
        $untouched = ChecklistItem::factory()->for($list)->create(['name' => 'Coffee']);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $item->id)
            ->assertSet('editingName', 'Oat milk')
            ->set('editingName', '  Almond milk  ')
            ->call('updateItem')
            ->assertHasNoErrors()
            ->assertSet('editingItemId', null)
            ->assertSee('Almond milk');

        expect($item->fresh())
            ->name->toBe('Almond milk')
            ->isCompleted()->toBeTrue();
        expect($untouched->fresh()->name)->toBe('Coffee');
    });

    test('changes and removes a wish list item link', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->wishlist()->create();
        $item = ChecklistItem::factory()->for($list)->create(['name' => 'Headphones', 'url' => 'https://shop.example/old']);

        $page = Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $item->id)
            ->assertSet('editingUrl', 'https://shop.example/old')
            ->set('editingUrl', '  https://shop.example/new  ')
            ->call('updateItem')
            ->assertHasNoErrors()
            ->assertSeeHtml('href="https://shop.example/new"');

        expect($item->fresh()->url)->toBe('https://shop.example/new');

        $page->call('editItem', $item->id)
            ->set('editingUrl', '')
            ->call('updateItem')
            ->assertHasNoErrors();

        expect($item->fresh())
            ->name->toBe('Headphones')
            ->url->toBeNull();
    });

    test('adds a link to a wish list item that had none', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->wishlist()->create();
        $item = ChecklistItem::factory()->for($list)->create(['name' => 'Socks', 'url' => null]);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $item->id)
            ->assertSeeHtml('placeholder="Link (optional)"')
            ->set('editingUrl', 'https://shop.example/socks')
            ->call('updateItem')
            ->assertHasNoErrors();

        expect($item->fresh()->url)->toBe('https://shop.example/socks');
    });

    test('an edited link must be an http or https url', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->wishlist()->create();
        $item = ChecklistItem::factory()->for($list)->create(['url' => 'https://shop.example/old']);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $item->id)
            ->set('editingUrl', 'javascript:alert(1)')
            ->call('updateItem')
            ->assertHasErrors(['editingUrl' => 'url'])
            ->assertSet('editingItemId', $item->id);

        expect($item->fresh()->url)->toBe('https://shop.example/old');
    });

    test('other lists only offer the link field when the item already has a link', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create(['type' => ChecklistType::Shopping]);
        $plain = ChecklistItem::factory()->for($list)->create(['name' => 'Coffee', 'url' => null]);
        $linked = ChecklistItem::factory()->for($list)->create(['name' => 'Beans', 'url' => 'https://shop.example/beans']);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $plain->id)
            ->assertDontSeeHtml('placeholder="Link (optional)"')
            ->set('editingUrl', 'https://shop.example/sneaky')
            ->call('updateItem')
            ->assertHasNoErrors()
            ->call('editItem', $linked->id)
            ->assertSeeHtml('placeholder="Link (optional)"')
            ->set('editingUrl', '')
            ->call('updateItem')
            ->assertHasNoErrors();

        expect($plain->fresh()->url)->toBeNull()
            ->and($linked->fresh()->url)->toBeNull();
    });

    test('cancelling an edit keeps the original name', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $item = ChecklistItem::factory()->for($list)->create(['name' => 'Oat milk']);

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('editItem', $item->id)
            ->set('editingName', 'Almond milk')
            ->call('cancelEdit')
            ->assertSet('editingItemId', null);

        expect($item->fresh()->name)->toBe('Oat milk');
    });

    test('removes an item', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        $item = ChecklistItem::factory()->for($list)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('removeItem', $item->id);

        expect($list->items())->count()->toBe(0);
    });

    test('clears completed items', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        ChecklistItem::factory()->for($list)->count(2)->create();
        ChecklistItem::factory()->for($list)->completed()->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('clearCompleted');

        expect($list->items())->count()->toBe(2);
    });

    test('asks before deleting done items, naming them', function (array $done, string $message) {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create(['name' => 'Groceries']);
        ChecklistItem::factory()->for($list)->create(['name' => 'Rice']);
        foreach ($done as $name) {
            ChecklistItem::factory()->for($list)->completed()->create(['name' => $name]);
        }

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->assertSee('Delete done items')
            ->assertSeeHtml('wire:confirm="' . e($message) . '"');
    })->with([
        'one' => [['Milk'], 'Milk will be deleted from “Groceries” for everyone on your team.'],
        'three' => [['Milk', 'Eggs', 'Bread'], 'Milk, Eggs and Bread will be deleted from “Groceries” for everyone on your team.'],
        'more than three' => [['Milk', 'Eggs', 'Bread', 'Tea', 'Jam'], 'Milk, Eggs, Bread and 2 more will be deleted from “Groceries” for everyone on your team.'],
    ]);

    test('unchecks everything without deleting', function () {
        $user = User::factory()->create();
        $list = Checklist::factory()->for($user->currentTeam)->create();
        ChecklistItem::factory()->for($list)->completed()->count(2)->create();

        Livewire::actingAs($user)
            ->test('pages::lists.show', ['checklist' => $list])
            ->call('resetList');

        expect($list->items())
            ->count()->toBe(2)
            ->completed()->count()->toBe(0);
    });
});

test('breadcrumb links back to the index', function () {
    $user = User::factory()->create();
    $checklist = Checklist::factory()->for($user->currentTeam)->create();

    Livewire::actingAs($user)
        ->test('pages::lists.show', ['checklist' => $checklist])
        ->assertSeeHtml('href="' . route('lists.index') . '"');
});
