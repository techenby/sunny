<?php

use App\Enums\ItemType;
use App\Models\Item;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $this->get('/any-team/inventory')
        ->assertRedirect(route('login'));
});

test('authenticated users can visit the items page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('inventory.index'))
        ->assertOk();
});

test('renders items for the current team only', function () {
    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->create(['name' => 'Brown Hammer']);
    Item::factory()->create(['name' => 'Pink Hammer']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertSee('Brown Hammer')
        ->assertDontSee('Pink Hammer');
});

test('shows the item photo in place of the icon', function () {
    Storage::fake();

    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->withPhoto("teams/{$user->current_team_id}/items/brown-hammer.png")->create([
        'name' => 'Brown Hammer',
    ]);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertSeeHtml('brown-hammer.png');
});

test('can search items by name', function () {
    $user = User::factory()->create();
    Item::factory()
        ->count(2)
        ->for($user->currentTeam)
        ->sequence(
            ['name' => 'Hammer', 'parent_id' => null],
            ['name' => 'Screwdriver', 'parent_id' => null]
        )
        ->create();

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertSeeHtml('<span>Hammer</span>')
        ->assertSeeHtml('<span>Screwdriver</span>')
        ->set('search', 'Hammer')
        ->assertSeeHtml('<span>Hammer</span>')
        ->assertDontSeeHtml('<span>Screwdriver</span>');
});

test('searching resets to the first page', function () {
    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->count(10)->create();
    Item::factory()->for($user->currentTeam)->create(['name' => 'Hammer']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->call('setPage', 2)
        ->set('search', 'Hammer')
        ->assertSet('paginators.page', 1)
        ->assertSeeHtml('<span>Hammer</span>');
});

test('searches items case insensitively', function () {
    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->create(['name' => '3D Printed Foot Stool']);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Dining Chair']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('search', 'foot')
        ->assertSeeHtml('<span>3D Printed Foot Stool</span>')
        ->assertDontSeeHtml('<span>Dining Chair</span>');
});

test('searches all current team items while viewing a parent', function () {
    $user = User::factory()->create();
    $bedroom = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
    Item::factory()->for($user->currentTeam)->childOf($bedroom)->create(['name' => 'Wool Blanket']);
    Item::factory()->for($user->currentTeam)->childOf($garage)->create(['name' => 'Framing Hammer']);
    Item::factory()->create(['name' => 'Pink Hammer']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->call('navigateDown', $bedroom->id)
        ->assertSeeHtml('<span>Wool Blanket</span>')
        ->assertDontSeeHtml('<span>Framing Hammer</span>')
        ->set('search', 'Hammer')
        ->assertSeeHtml('<span>Framing Hammer</span>')
        ->assertDontSeeHtml('<span>Wool Blanket</span>')
        ->assertDontSeeHtml('<span>Pink Hammer</span>');
});

test('search results show the full trail of places they are inside', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
    $shelf = Item::factory()->for($user->currentTeam)->bin()->childOf($garage)->create(['name' => 'Metal Shelf']);
    Item::factory()->for($user->currentTeam)->childOf($shelf)->create(['name' => 'Framing Hammer']);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Rubber Hammer']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertDontSee('Garage › Metal Shelf')
        ->set('search', 'Hammer')
        ->assertSee('Garage › Metal Shelf')
        ->assertSeeInOrder(['Framing Hammer', 'Metal Shelf', 'Rubber Hammer', 'Not in a place yet']);
});

test('search results open the item page even when they have things inside', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
    Item::factory()->for($user->currentTeam)->childOf($garage)->create();

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertDontSeeHtml('href="' . route('inventory.show', ['item' => $garage]) . '" wire:navigate')
        ->set('search', 'Garage')
        ->assertSeeHtml('wire:navigate')
        ->assertDontSeeHtml('wire:click="navigateDown(' . $garage->id . ')"');
});

test('searching says it looks through everything and can be cleared', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
    Item::factory()->for($user->currentTeam)->childOf($garage)->create(['name' => 'Ladder']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->call('navigateDown', $garage->id)
        ->set('search', 'Lad')
        ->assertSee('Results for “Lad”')
        ->assertSee('Looking through all of your inventory.')
        ->set('search', '')
        ->assertDontSee('Results for')
        ->assertSet('parentId', $garage->id);
});

test('search matches the extra details and shows which one matched', function () {
    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->create(['name' => 'Cordless Drill', 'metadata' => ['brand' => 'Husky', 'color' => 'Red']]);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Tape Measure', 'metadata' => ['brand' => 'Stanley']]);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Garden Hose']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('search', 'husky')
        ->assertSeeHtml('<span>Cordless Drill</span>')
        ->assertSee('Brand: Husky')
        ->assertDontSeeHtml('<span>Tape Measure</span>')
        ->assertDontSeeHtml('<span>Garden Hose</span>')
        ->set('search', 'brand')
        ->assertDontSeeHtml('<span>Cordless Drill</span>');
});

test('search lists names that start with the search first, then other names, then details', function () {
    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->create(['name' => 'Apron', 'metadata' => ['note' => 'Hammer loop']]);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Claw Hammer']);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Hammer']);
    Item::factory()->for($user->currentTeam)->create(['name' => 'Hammer Drill']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('search', 'hammer')
        ->assertSeeInOrder(['<span>Hammer<', '<span>Hammer Drill<', '<span>Claw Hammer<', '<span>Apron<'], false);
});

test('rows link to the item page', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertSeeHtml('href="' . route('inventory.show', ['item' => $garage]) . '"');
});

describe('grouping at the top level', function () {
    test('lists places first and loose things under not in a place yet', function () {
        $user = User::factory()->create();
        Item::factory()->for($user->currentTeam)->create(['name' => 'Camping Tent']);
        Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
        Item::factory()->for($user->currentTeam)->bin()->create(['name' => 'Blue Tote']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSeeInOrder(['Places in your home', 'Garage', 'Not in a place yet', 'Blue Tote', 'Camping Tent'])
            ->call('sort', 'name')
            ->assertSeeInOrder(['Places in your home', 'Garage', 'Not in a place yet', 'Camping Tent', 'Blue Tote']);
    });

    test('counts everything in each group', function () {
        $user = User::factory()->create();
        Item::factory()->for($user->currentTeam)->location()->count(2)->create();
        Item::factory()->for($user->currentTeam)->create(['name' => 'Camping Tent']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSeeInOrder(['Places in your home', '2 places', 'Not in a place yet', '1 thing']);
    });

    test('leaves out a heading for a group with nothing in it', function () {
        $user = User::factory()->create();
        Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSee('Places in your home')
            ->assertDontSee('Open one and choose Move to put it away.');
    });

    test('does not group inside a place, in search results or when filtering', function () {
        $user = User::factory()->create();
        $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
        Item::factory()->for($user->currentTeam)->location()->childOf($garage)->create(['name' => 'Loft']);
        Item::factory()->for($user->currentTeam)->childOf($garage)->create(['name' => 'Ladder']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSee('Places in your home')
            ->set('search', 'L')
            ->assertDontSee('Places in your home')
            ->set('search', '')
            ->set('filters.types', ['location'])
            ->assertDontSee('Places in your home')
            ->set('filters.types', [])
            ->set('filters.showTrashed', true)
            ->assertDontSee('Places in your home')
            ->set('filters.showTrashed', false)
            ->call('navigateDown', $garage->id)
            ->assertDontSee('Places in your home');
    });
});

test('can sort items', function () {
    $user = User::factory()->create();
    Item::factory()->count(2)->for($user->currentTeam)->sequence(['name' => 'Bravo'], ['name' => 'Alpha'])->create();

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertSeeInOrder(['Alpha', 'Bravo'])
        ->call('sort', 'name')
        ->assertSeeInOrder(['Bravo', 'Alpha']);
});

describe('can navigate between levels', function () {
    test('can navigate down into a child item', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        Item::factory()->for($user->currentTeam)->bin()->childOf($parent)->create(['name' => 'Closet']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSeeHtml('<span>Bedroom</span>')
            ->assertDontSeeHtml('<span>Closet</span>')
            ->call('navigateDown', $parent->id)
            ->assertSeeHtml('<span>Closet</span>')
            ->assertSet('parentId', $parent->id);
    });

    test('breadcrumbs show full ancestor path', function () {
        $user = User::factory()->create();
        $bedroom = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        $closet = Item::factory()->for($user->currentTeam)->bin()->childOf($bedroom)->create(['name' => 'Right Closet']);
        $tote = Item::factory()->for($user->currentTeam)->bin()->childOf($closet)->create(['name' => 'Game Tote']);
        $game = Item::factory()->for($user->currentTeam)->bin()->childOf($tote)->create(['name' => 'Catan']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $bedroom->id)
            ->call('navigateDown', $closet->id)
            ->call('navigateDown', $tote->id)
            ->assertSeeInOrder(['Inventory', 'Bedroom', 'Right Closet', 'Game Tote']);
    });

    test('root level shows the page title without breadcrumbs', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSee('Every room, bin and box in your home, and what’s inside.')
            ->assertDontSeeHtml('data-flux-breadcrumbs')
            ->assertSet('parentId', null);
    });

    test('clicking a breadcrumb navigates to that level', function () {
        $user = User::factory()->create();
        $bedroom = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        $closet = Item::factory()->for($user->currentTeam)->bin()->childOf($bedroom)->create(['name' => 'Right Closet']);
        Item::factory()->for($user->currentTeam)->bin()->childOf($closet)->create(['name' => 'Game Tote']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $bedroom->id)
            ->call('navigateDown', $closet->id)
            ->assertSeeHtml('<span>Game Tote</span>')
            ->call('navigateDown', $bedroom->id)
            ->assertSet('parentId', $bedroom->id)
            ->assertSeeHtml('<span>Right Closet</span>')
            ->assertDontSeeHtml('<span>Game Tote</span>');
    });

    test('clicking item without children redirects to show', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        $child = Item::factory()->for($user->currentTeam)->childOf($parent)->bin()->create(['name' => 'Closet']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $parent->id)
            ->call('navigateDown', $child->id)
            ->assertRedirect(route('inventory.show', ['item' => $child]));
    });

    test('navigating down resets to the first page', function () {
        $user = User::factory()->create();
        Item::factory()->for($user->currentTeam)->location()->count(10)->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Zebra Room']);
        Item::factory()->for($user->currentTeam)->bin()->childOf($parent)->create(['name' => 'Closet']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('setPage', 2)
            ->call('navigateDown', $parent->id)
            ->assertSet('paginators.page', 1)
            ->assertSeeHtml('<span>Closet</span>');
    });

    test('returning to the top level resets to the first page', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        Item::factory()->for($user->currentTeam)->bin()->childOf($parent)->count(11)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $parent->id)
            ->call('setPage', 2)
            ->set('parentId', null)
            ->assertSet('paginators.page', 1)
            ->assertSeeHtml('<span>Bedroom</span>');
    });
});

describe('can create and edit', function () {
    test('create pre-fills parent_id with current parentId', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        Item::factory()->for($user->currentTeam)->childOf($parent)->bin()->create(['name' => 'Tote']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $parent->id)
            ->call('create')
            ->assertSet('form.parent_id', $parent->id);
    });

    test('create does not pre-fill parent_id at root level', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('create')
            ->assertSet('form.parent_id', null);
    });

    test('create resets form before pre-filling parent_id', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        $item = Item::factory()->for($user->currentTeam)->childOf($parent)->create(['name' => 'Guitar']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $parent->id)
            ->call('edit', $item->id)
            ->assertSet('form.name', 'Guitar')
            ->call('create')
            ->assertSet('form.name', '')
            ->assertSet('form.parent_id', $parent->id);
    });

    test('can create an item without a parent', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Guitar')
            ->set('form.type', ItemType::Item)
            ->call('save')
            ->assertHasNoErrors();

        expect(Item::firstWhere('name', 'Guitar'))->not->toBeNull()
            ->team_id->toBe($user->current_team_id)
            ->parent_id->toBeNull();
    });

    test('can create an item with a parent', function () {
        $user = User::factory()->create();
        $location = Item::factory()->for($user->currentTeam)->create(['name' => 'Bedroom']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Guitar')
            ->set('form.type', 'item')
            ->set('form.parent_id', $location->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.name', '')
            ->set('form.type', null)
            ->assertSet('form.parent_id', null);

        expect(Item::firstWhere('name', 'Guitar'))
            ->team_id->toBe($user->current_team_id)
            ->parent_id->toBe($location->id);
    });

    test('can edit an item', function () {
        $user = User::factory()->create();
        $bin = Item::factory()->for($user->currentTeam)->create(['name' => 'Soft Shell Case', 'type' => ItemType::Bin]);
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Guitar']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('edit', $item->id)
            ->assertSet('form.name', 'Guitar')
            ->assertSet('form.parent_id', null)
            ->set('form.name', 'Yamaha Guitar')
            ->set('form.parent_id', $bin->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('form.name', '')
            ->assertSet('form.parent_id', null);

        expect($item->fresh())
            ->name->toBe('Yamaha Guitar')
            ->parent_id->toBe($bin->id);
    });

    test('cannot edit an item from another team', function () {
        $user = User::factory()->create();
        $otherItem = Item::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('edit', $otherItem->id)
            ->assertNotFound();
    });
});

describe('can delete', function () {
    test('can soft delete an item', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('delete', $item->id);

        expect($item->fresh()->trashed())->toBeTrue();
    });

    test('cannot delete an item from another team', function () {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('delete', $item->id)
            ->assertNotFound();
    });

    test('deleting a parent nullifies children parent_id', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create();
        $child = Item::factory()->for($user->currentTeam)->childOf($parent)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('delete', $parent->id);

        expect($child->fresh()->parent_id)->toBeNull();
    });
});

describe('can view and restore deleted items', function () {
    test('deleted items are hidden by default', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Deleted Widget']);
        $item->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertDontSee('Deleted Widget');
    });

    test('can toggle to show deleted items', function () {
        $user = User::factory()->create();
        $active = Item::factory()->for($user->currentTeam)->create(['name' => 'Active Widget']);
        $deleted = Item::factory()->for($user->currentTeam)->create(['name' => 'Deleted Widget']);
        $deleted->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->assertSeeHtml('<span>Active Widget</span>')
            ->assertDontSeeHtml('<span>Deleted Widget</span>')
            ->set('filters.showTrashed', true)
            ->assertSeeHtml('<span>Deleted Widget</span>')
            ->assertDontSeeHtml('<span>Active Widget</span>');
    });

    test('can restore a deleted item', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Restored Widget']);
        $item->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.showTrashed', true)
            ->assertSee('Restored Widget')
            ->call('restore', $item->id);

        expect($item->fresh())
            ->not->toBeNull()
            ->trashed()->toBeFalse();
    });

    test('restoring an item whose place is still deleted moves it to the top level', function () {
        $user = User::factory()->create();
        $place = Item::factory()->location()->for($user->currentTeam)->create();
        $item = Item::factory()->childOf($place)->create(['name' => 'Lost Widget']);
        $item->delete();
        $place->purge();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.showTrashed', true)
            ->call('restore', $item->id)
            ->set('filters.showTrashed', false)
            ->assertSeeHtml('<span>Lost Widget</span>');

        expect($item->fresh()->parent_id)->toBeNull();
    });

    test('cannot restore an item from another team', function () {
        $user = User::factory()->create();
        $item = Item::factory()->create();
        $item->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.showTrashed', true)
            ->call('restore', $item->id)
            ->assertNotFound();
    });
});

describe('can permanently delete items', function () {
    test('can force delete a trashed item', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create();
        $item->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.showTrashed', true)
            ->call('forceDelete', $item->id);

        expect($item->fresh())->toBeNull();
    });

    test('force deleting removes the item\'s photo files', function () {
        Storage::fake();
        Storage::put('teams/1/items/front.jpg', 'front');
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->withPhoto('teams/1/items/front.jpg')->create();
        $item->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.showTrashed', true)
            ->call('forceDelete', $item->id);

        Storage::assertMissing('teams/1/items/front.jpg');
    });

    test('cannot force delete an item from another team', function () {
        $user = User::factory()->create();
        $item = Item::factory()->create();
        $item->delete();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.showTrashed', true)
            ->call('forceDelete', $item->id)
            ->assertNotFound();
    });
});

describe('can add item metadata', function () {
    test('can create an item with metadata', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('create')
            ->set('form.name', 'Test Item')
            ->set('form.type', ItemType::Item->value)
            ->set('form.metadata', [
                ['key' => 'url', 'value' => 'https://amazon.com'],
                ['key' => 'price', 'value' => '$20'],
            ])
            ->call('save');

        $item = Item::where('name', 'Test Item')->first();

        expect($item)
            ->not->toBeNull()
            ->metadata->toBe([
                'url' => 'https://amazon.com',
                'price' => '$20',
            ]);
    });

    test('can update an item with metadata', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create([
            'metadata' => ['color' => 'red'],
        ]);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('edit', $item->id)
            ->set('form.metadata', [
                ['key' => 'color', 'value' => 'blue'],
                ['key' => 'size', 'value' => 'large'],
            ])
            ->call('save');

        expect($item->fresh()->metadata)->toBe([
            'color' => 'blue',
            'size' => 'large',
        ]);
    });

    test('empty metadata keys are filtered out', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('create')
            ->set('form.name', 'Filtered Item')
            ->set('form.type', ItemType::Item->value)
            ->set('form.metadata', [
                ['key' => '', 'value' => 'orphan'],
                ['key' => 'valid', 'value' => 'kept'],
            ])
            ->call('save');

        $item = Item::where('name', 'Filtered Item')->first();

        expect($item->metadata)->toBe(['valid' => 'kept']);
    });

    test('item with no metadata stores null', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('create')
            ->set('form.name', 'No Meta Item')
            ->set('form.type', ItemType::Item->value)
            ->call('save');

        $item = Item::where('name', 'No Meta Item')->first();

        expect($item->metadata)->toBeNull();
    });

    test('metadata value is required when key is present', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('create')
            ->set('form.name', 'Missing Value Item')
            ->set('form.type', ItemType::Item->value)
            ->set('form.metadata', [
                ['key' => 'color', 'value' => ''],
            ])
            ->call('save')
            ->assertHasErrors('form.metadata.0.value');
    });

    test('duplicate metadata keys are rejected', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('create')
            ->set('form.name', 'Dupe Keys Item')
            ->set('form.type', ItemType::Item->value)
            ->set('form.metadata', [
                ['key' => 'color', 'value' => 'red'],
                ['key' => 'color', 'value' => 'blue'],
            ])
            ->call('save')
            ->assertHasErrors('form.metadata.1.key');
    });

    test('editing an item loads existing metadata', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create([
            'metadata' => ['url' => 'https://example.com'],
        ]);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('edit', $item->id)
            ->assertSet('form.metadata', [
                ['key' => 'url', 'value' => 'https://example.com'],
            ]);
    });
});

describe('can manage item photos', function () {
    test('can create an item with a photo', function () {
        Storage::fake();
        $user = User::factory()->create();
        $photo = UploadedFile::fake()->image('guitar.jpg');

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Guitar')
            ->set('form.type', ItemType::Item->value)
            ->set('form.photo', $photo)
            ->call('save')
            ->assertHasNoErrors();

        $item = Item::where('name', 'Guitar')->first();

        expect($item->photos)->toHaveCount(1);
        Storage::assertExists($item->photos->first()->path);
    });

    test('can create an item without a photo', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Screwdriver')
            ->set('form.type', ItemType::Item->value)
            ->call('save')
            ->assertHasNoErrors();

        expect(Item::where('name', 'Screwdriver')->first()->photos)->toBeEmpty();
    });

    test('editing an item leaves its photos alone', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->withPhoto('teams/1/items/guitar.jpg')->create(['name' => 'Guitar']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('edit', $item->id)
            ->set('form.name', 'Bass guitar')
            ->call('save')
            ->assertHasNoErrors();

        expect($item->fresh())
            ->name->toBe('Bass guitar')
            ->photos->pluck('path')->all()->toBe(['teams/1/items/guitar.jpg']);
    });

    test('can drop a chosen photo before saving', function () {
        Storage::fake();
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Guitar')
            ->set('form.type', ItemType::Item->value)
            ->set('form.photo', UploadedFile::fake()->image('guitar.jpg'))
            ->call('removePhoto')
            ->assertSet('form.photo', null)
            ->call('save')
            ->assertHasNoErrors();

        expect(Item::where('name', 'Guitar')->first()->photos)->toBeEmpty();
    });

    test('the item form takes a photo up to 10 MB and refuses a larger one', function () {
        Storage::fake();
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Amp')
            ->set('form.type', ItemType::Item->value)
            ->set('form.photo', UploadedFile::fake()->image('amp.jpg')->size(10_241))
            ->call('save')
            ->assertHasErrors(['form.photo' => 'The photo can be up to 10 MB.']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Guitar')
            ->set('form.type', ItemType::Item->value)
            ->set('form.photo', UploadedFile::fake()->image('guitar.jpg')->size(8_000))
            ->call('save')
            ->assertHasNoErrors();

        expect(Item::where('name', 'Guitar')->sole()->photos)->toHaveCount(1)
            ->and(Item::where('name', 'Amp')->exists())->toBeFalse();
    });

    test('photo validation rejects non-image files', function () {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('form.name', 'Guitar')
            ->set('form.type', ItemType::Item->value)
            ->set('form.photo', $file)
            ->call('save')
            ->assertHasErrors('form.photo');
    });
});

test('the item form refuses a place it should not have', function (string $place, string $message) {
    $user = User::factory()->create();
    $shelf = Item::factory()->for($user->currentTeam)->create(['name' => 'Shelf']);
    $bin = Item::factory()->for($user->currentTeam)->childOf($shelf)->create(['name' => 'Bin']);
    $elsewhere = Item::factory()->create(['name' => 'Their safe']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->call('edit', $shelf->id)
        ->set('form.parent_id', ['another team' => $elsewhere, 'itself' => $shelf, 'something it holds' => $bin][$place]->id)
        ->call('save')
        ->assertHasErrors(['form.parent_id' => $message]);

    expect($shelf->fresh()->parent_id)->toBeNull();
})->with([
    ['another team', 'That place isn’t in this team.'],
    ['itself', 'An item can’t go inside itself or inside something it holds.'],
    ['something it holds', 'An item can’t go inside itself or inside something it holds.'],
]);

describe('bulk update parent', function () {
    test('can bulk update parent for selected items', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        $itemA = Item::factory()->for($user->currentTeam)->create(['name' => 'Guitar']);
        $itemB = Item::factory()->for($user->currentTeam)->create(['name' => 'Amp']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$itemA->id, $itemB->id])
            ->set('bulkParentId', $parent->id)
            ->call('updateParent')
            ->assertHasNoErrors();

        expect($itemA->fresh()->parent_id)->toBe($parent->id)
            ->and($itemB->fresh()->parent_id)->toBe($parent->id);
    });

    test('can bulk move items to top level', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        $itemA = Item::factory()->for($user->currentTeam)->childOf($parent)->create(['name' => 'Guitar']);
        $itemB = Item::factory()->for($user->currentTeam)->childOf($parent)->create(['name' => 'Amp']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$itemA->id, $itemB->id])
            ->set('bulkParentId', null)
            ->call('updateParent')
            ->assertHasNoErrors();

        expect($itemA->fresh()->parent_id)->toBeNull()
            ->and($itemB->fresh()->parent_id)->toBeNull();
    });

    test('bulk update refuses a place in another team', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Guitar']);
        $elsewhere = Item::factory()->create(['name' => 'Their safe']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$item->id])
            ->set('bulkParentId', $elsewhere->id)
            ->call('updateParent')
            ->assertHasErrors('bulkParentId');

        expect($item->fresh()->parent_id)->toBeNull();
    });

    test('bulk update refuses to put an item inside itself', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Guitar']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$item->id])
            ->set('bulkParentId', $item->id)
            ->call('updateParent')
            ->assertHasErrors('bulkParentId');

        expect($item->fresh()->parent_id)->toBeNull();
    });

    test('bulk update resets selected and bulkParentId after success', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$item->id])
            ->call('updateParent')
            ->assertSet('selected', [])
            ->assertSet('bulkParentId', null);
    });

    test('bulk parent options excludes selected items and their descendants', function () {
        $user = User::factory()->create();
        $forDeck = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'For Deck']);
        $tangerines = Item::factory()->for($user->currentTeam)->childOf($forDeck)->create(['name' => 'Tangerines']);
        $aftDeck = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Aft Deck']);

        $component = Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$forDeck->id]);

        $options = $component->get('bulkParentOptions');

        expect($options->pluck('id')->toArray())
            ->toContain($aftDeck->id)
            ->not->toContain($forDeck->id)
            ->not->toContain($tangerines->id);
    });

    test('opening bulk update parent modal pre-fills current parentId', function () {
        $user = User::factory()->create();
        $parent = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Bedroom']);
        Item::factory()->for($user->currentTeam)->childOf($parent)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('parentId', $parent->id)
            ->call('openBulkUpdateParentModal')
            ->assertSet('bulkParentId', $parent->id);
    });

    test('opening bulk update parent modal sets null when at root level', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openBulkUpdateParentModal')
            ->assertSet('bulkParentId', null);
    });

    test('bulk update requires at least one selected item', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [])
            ->call('updateParent')
            ->assertHasErrors('selected');
    });

    test('ignores items from another team', function () {
        $user = User::factory()->create();
        $otherItem = Item::factory()->create(['parent_id' => null]);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$otherItem->id])
            ->call('updateParent')
            ->assertHasNoErrors();

        expect($otherItem->fresh()->parent_id)->toBeNull();
    });
});

describe('bulk delete', function () {
    test('can bulk delete selected items', function () {
        $user = User::factory()->create();
        [$itemA, $itemB, $itemC] = Item::factory()->count(3)->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$itemA->id, $itemC->id])
            ->call('bulkDelete')
            ->assertHasNoErrors()
            ->assertSet('selected', []);

        expect($itemA->fresh())->toBeTrashed()
            ->and($itemB->fresh())->not->toBeTrashed()
            ->and($itemC->fresh())->toBeTrashed();
    });

    test('bulk delete does nothing when no items are selected', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('bulkDelete')
            ->assertHasNoErrors();
    });

    test('can bulk restore selected trashed items', function () {
        $user = User::factory()->create();
        [$itemA, $itemB, $itemC] = Item::factory()->count(3)->for($user->currentTeam)->trashed()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('selected', [$itemA->id, $itemC->id])
            ->call('bulkRestore')
            ->assertHasNoErrors()
            ->assertSet('selected', []);

        expect($itemA->fresh())->not->toBeTrashed()
            ->and($itemB->fresh())->toBeTrashed()
            ->and($itemC->fresh())->not->toBeTrashed();
    });
});

describe('can generate qr codes', function () {
    test('can show qr code for an item', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Guitar']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('showQrCode', $item->id)
            ->assertSet('qrCode.name', 'Guitar')
            ->assertNotSet('qrCode.svg', '');
    });

    test('qr code svg contains valid svg markup', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create();

        $component = Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('showQrCode', $item->id);

        expect($component->get('qrCode.svg'))->toContain('<svg');
    });

    test('cannot show qr code for an item from another team', function () {
        $user = User::factory()->create();
        $otherItem = Item::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('showQrCode', $otherItem->id)
            ->assertNotFound();
    });
});

describe('move to team feature', function () {
    test('can move item to another team', function () {
        [$merry, $sunny] = Team::factory()->count(2)->sequence(['name' => 'Merry'], ['name' => 'Sunny'])->create();
        $user = User::factory()->hasAttached([$merry, $sunny])->create();

        $item = Item::factory()->for($user->currentTeam)->create([
            'name' => 'Tangerines',
        ]);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openMoveModal', $item->id)
            ->assertSet('moveItemId', $item->id)
            ->set('moveToTeamId', $sunny->id)
            ->call('moveToTeam');

        expect($item->fresh())
            ->team_id->toBe($sunny->id)
            ->parent_id->toBeNull();

        expect($user->currentTeam->items()->where('name', 'Tangerines')->exists())->toBeFalse();
    });

    test('cannot move item to a team user does not belong to', function () {
        $user = User::factory()->create();
        $otherTeam = Team::factory()->create();

        $item = Item::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openMoveModal', $item->id)
            ->set('moveToTeamId', $otherTeam->id)
            ->call('moveToTeam')
            ->assertHasErrors('moveToTeamId');
    });

    test('cannot move item to the team it is already in', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openMoveModal', $item->id)
            ->set('moveToTeamId', $user->current_team_id)
            ->call('moveToTeam')
            ->assertHasErrors(['moveToTeamId' => 'not_in'])
            ->assertSee('The selected team is invalid.');

        expect($item->fresh()->team_id)->toBe($user->current_team_id);
    });
});

describe('can duplicate items', function () {
    test('can duplicate an item multiple times', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create(['name' => 'Hammer']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openDuplicateModal', $item->id)
            ->assertSet('duplicateItemId', $item->id)
            ->assertSet('duplicateCount', 1)
            ->set('duplicateCount', 3)
            ->call('duplicate')
            ->assertHasNoErrors()
            ->assertSet('duplicateItemId', null)
            ->assertSet('duplicateCount', 1);

        expect($user->currentTeam->items()->where('name', 'Hammer')->count())->toBe(4);
    });

    test('duplicate count must be between 1 and 25', function () {
        $user = User::factory()->create();
        $item = Item::factory()->for($user->currentTeam)->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openDuplicateModal', $item->id)
            ->set('duplicateCount', 0)
            ->call('duplicate')
            ->assertHasErrors(['duplicateCount' => 'min'])
            ->set('duplicateCount', 26)
            ->call('duplicate')
            ->assertHasErrors(['duplicateCount' => 'max']);

        expect(Item::count())->toBe(1);
    });

    test('cannot duplicate an item from another team', function () {
        $user = User::factory()->create();
        $item = Item::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('openDuplicateModal', $item->id)
            ->call('duplicate')
            ->assertNotFound();
    });
});

describe('can filter', function () {
    test('type filter only shows items by type', function () {
        $user = User::factory()->create();

        $location = Item::factory()->location()->for($user->currentTeam)->create(['name' => 'Merry']);
        Item::factory()->for($user->currentTeam)->childOf($location)->item()->create(['name' => 'Tangerines']);
        Item::factory()->for($user->currentTeam)->item()->create(['name' => 'Golden Bell']);
        Item::factory()->for($user->currentTeam)->bin()->create(['name' => 'Treasure Chest']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->set('filters.types', [ItemType::Item])
            ->assertSeeHtml('<span>Golden Bell</span>')
            ->assertDontSeeHtml('<span>Treasure Chest</span>')
            ->assertDontSeeHtml('<span>Merry</span>')
            ->assertDontSeeHtml('<span>Tangerines</span>')
            ->set('filters.types', [ItemType::Bin])
            ->assertDontSeeHtml('<span>Golden Bell</span>')
            ->assertSeeHtml('<span>Treasure Chest</span>')
            ->assertDontSeeHtml('<span>Merry</span>')
            ->assertDontSeeHtml('<span>Tangerines</span>')
            ->set('filters.types', [ItemType::Location])
            ->assertDontSeeHtml('<span>Golden Bell</span>')
            ->assertDontSeeHtml('<span>Treasure Chest</span>')
            ->assertSeeHtml('<span>Merry</span>')
            ->assertDontSeeHtml('<span>Tangerines</span>');
    });

    test('type filter works when navigated into a child', function () {
        $user = User::factory()->create();

        $location = Item::factory()->location()->for($user->currentTeam)->create(['name' => 'Merry']);
        Item::factory()->for($user->currentTeam)->childOf($location)->item()->create(['name' => 'Tangerines']);
        Item::factory()->for($user->currentTeam)->childOf($location)->bin()->create(['name' => 'Small Box']);

        Livewire::actingAs($user)
            ->test('pages::inventory.index')
            ->call('navigateDown', $location->id)
            ->assertSeeHtml('<span>Tangerines</span>')
            ->assertSeeHtml('<span>Small Box</span>')
            ->set('filters.types', [ItemType::Item])
            ->assertSeeHtml('<span>Tangerines</span>')
            ->assertDontSeeHtml('<span>Small Box</span>')
            ->set('filters.types', [ItemType::Bin])
            ->assertDontSeeHtml('<span>Tangerines</span>')
            ->assertSeeHtml('<span>Small Box</span>');
    });
});

test('shows the item photo in place of the type icon', function () {
    Storage::fake();

    $user = User::factory()->create();
    Item::factory()->for($user->currentTeam)->withPhoto("teams/{$user->current_team_id}/items/guitar.png")->create([
        'name' => 'Guitar',
    ]);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->assertSeeHtml('guitar.png');
});

test('an empty place teaches how inventory works', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('parentId', $garage->id)
        ->assertSeeHtml('data-test="empty-place"')
        ->assertSee('Garage is ready for its first Storage')
        ->assertSee(['Camping box', 'Tool chest', 'Holiday decorations', 'Paint shelf'])
        ->assertDontSee('Search inventory...');
});

test('a place with something in it does not show the lesson', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);
    Item::factory()->for($user->currentTeam)->bin()->childOf($garage)->create(['name' => 'Tool chest']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('parentId', $garage->id)
        ->assertDontSeeHtml('data-test="empty-place"')
        ->assertSee('Tool chest');
});

test('empty storage still says nothing is inside yet', function () {
    $user = User::factory()->create();
    $shelf = Item::factory()->for($user->currentTeam)->bin()->create(['name' => 'Shelf']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('parentId', $shelf->id)
        ->assertDontSeeHtml('data-test="empty-place"')
        ->assertSee('Nothing inside yet');
});

test('places without suggestions of their own get general ones', function () {
    $user = User::factory()->create();
    $stairs = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Under the stairs']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('parentId', $stairs->id)
        ->assertSee(['Top shelf', 'Storage box', 'Drawer', 'Cabinet']);
});

test('suggested storage is added to the place with one click', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('parentId', $garage->id)
        ->call('addStorage', 'Camping box')
        ->assertDontSeeHtml('data-test="empty-place"')
        ->assertSee('Camping box');

    $storage = $garage->children()->sole();

    expect($storage->name)->toBe('Camping box')
        ->and($storage->type)->toBe(ItemType::Bin)
        ->and($storage->team_id)->toBe($user->current_team_id);
});

test('only the suggested storage can be added with one click', function () {
    $user = User::factory()->create();
    $garage = Item::factory()->for($user->currentTeam)->location()->create(['name' => 'Garage']);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('parentId', $garage->id)
        ->call('addStorage', 'Treasure chest')
        ->assertNotFound();

    expect($garage->children()->exists())->toBeFalse();
});

test('a search detail cannot be asked for by item id', function () {
    $user = User::factory()->create();
    $elsewhere = Item::factory()->create(['name' => 'Laptop', 'metadata' => ['serial' => 'SN-12345']]);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('search', 'SN')
        ->call('matchedDetail', $elsewhere->id);
})->throws(MethodNotFoundException::class);

test('search and edit cope with details saved before they had to be text', function () {
    $user = User::factory()->create();
    $item = Item::factory()->for($user->currentTeam)->create([
        'name' => 'Tent',
        'metadata' => ['size' => ['w' => 2, 'h' => 3], 'count' => 4, 'brand' => 'REI'],
    ]);

    Livewire::actingAs($user)
        ->test('pages::inventory.index')
        ->set('search', 'rei')
        ->assertSee('Brand: REI')
        ->set('search', '"w":2')
        ->assertSee('Size: {"w":2,"h":3}')
        ->call('edit', $item->id)
        ->assertSet('form.metadata', [
            ['key' => 'size', 'value' => '{"w":2,"h":3}'],
            ['key' => 'count', 'value' => '4'],
            ['key' => 'brand', 'value' => 'REI'],
        ]);
});
