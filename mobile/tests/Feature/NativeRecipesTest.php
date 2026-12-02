<?php

use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Requests\SaveRecordRequest;
use App\Models\Recipe;
use App\NativeComponents\RecipeDetail;
use App\NativeComponents\Recipes;
use Illuminate\Support\Facades\DB;
use Native\Mobile\Events\Alert\ButtonPressed;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;

beforeEach(fn () => seedSunnyData());

it('lists recipes alphabetically with their source and total time', function () {
    $screen = Native::visit('/recipes')
        ->assertNavTitle('Recipes')
        ->assertAccessible();

    $labels = [];
    $collect = function (array $node) use (&$collect, &$labels): void {
        if (($node['type'] ?? null) === 'pressable' && str_starts_with($node['ref'] ?? '', 'recipe-')) {
            $labels[] = $node['props']['a11y_label'] ?? null;
        }

        foreach ($node['children'] ?? [] as $child) {
            $collect($child);
        }
    };
    $collect($screen->tree());

    expect($labels)->toBe([
        'Buttermilk Pancakes, allrecipes.com · 25 minutes',
        'Chocolate Chip Cookies, kingarthurbaking.com · 25 minutes',
        'Grandma’s Lasagna, Grandma’s recipe card · 1 hour 30 minutes',
        'Overnight Oats, 8 hours',
        'Veggie Lasagna, Grandma’s recipe card · 1 hour 30 minutes',
        'Weeknight Chili, budgetbytes.com · 45 minutes',
    ]);
});

it('filters recipes by name as you search', function () {
    Native::visit('/recipes')
        ->input('updateSearch', ' LASAGNA ')
        ->assertSee('Grandma’s Lasagna')
        ->assertSee('Veggie Lasagna')
        ->assertDontSee('Weeknight Chili')
        ->input('updateSearch', 'tacos')
        ->assertSee('No recipes match “tacos”')
        ->input('updateSearch', '')
        ->assertSee('Weeknight Chili');
});

it('opens a recipe from the list', function () {
    Native::visit('/recipes')
        ->tap('Weeknight Chili')
        ->assertNavigatedTo('/recipes/2')
        ->follow()
        ->assertScreen(RecipeDetail::class)
        ->assertSee('Weeknight Chili');
});

it('shows a recipe the way the web app does', function () {
    Native::visit('/recipes/1')
        ->assertElement('native_root_tabs', fn (array $node): bool => ($node['props']['nav_title'] ?? '') === '')
        ->assertElement('text', fn (array $node): bool => ($node['ref'] ?? null) === 'recipe-name'
            && ($node['props']['text'] ?? null) === 'Buttermilk Pancakes')
        ->assertElement('text', fn (array $node): bool => ($node['ref'] ?? null) === 'recipe-description'
            && ($node['props']['text'] ?? null) === 'Fluffy weekend pancakes that come together in one bowl.')
        ->assertSee('breakfast')
        ->assertSee('weekend')
        ->assertSee('allrecipes.com')
        ->assertSee('Total time')
        ->assertSee('25 minutes')
        ->assertSee('2 cups buttermilk')
        ->assertElement('row', fn (array $node): bool => ($node['ref'] ?? null) === 'step-3')
        ->assertSee('Let the batter rest for five minutes for taller pancakes.')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'recipe-add-steps')
        ->assertAccessible();
});

it('ticks ingredients off while cooking', function () {
    Native::visit('/recipes/1')
        ->tap('ingredient-1')
        ->assertSet('checkedIngredients', [1 => '2 cups buttermilk'])
        ->assertSee('1 of 6')
        ->tap('ingredient-0')
        ->tap('ingredient-1')
        ->assertSet('checkedIngredients', [0 => '2 cups flour']);
});

it('stops counting a ticked ingredient once a sync changes that line', function () {
    $screen = Native::visit('/recipes/1')
        ->tap('ingredient-1')
        ->tap('ingredient-5')
        ->assertSee('2 of 6');

    Recipe::find(1)->update(['ingredients' => "2 cups flour\n1 cup oat milk"]);

    $screen->emitNative('sunny-sync-complete', ['status' => 'finished'])
        ->assertDontSee('of 2')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'ingredient-1'
            && ($node['props']['a11y_label'] ?? null) === '1 cup oat milk');
});

it('skips blank recipe fields', function () {
    Native::visit('/recipes/5')
        ->assertDontSee('Cook time')
        ->assertDontSee('Source')
        ->assertDontSee('Notes')
        ->assertDontSee('Nutrition')
        ->assertMissingElement('text', fn (array $node): bool => ($node['ref'] ?? null) === 'recipe-description');
});

it('shows headings between ingredients and steps without counting them', function () {
    Recipe::find(1)->update([
        'ingredients' => "# Dry\n2 cups flour\n# Wet\n2 eggs",
        'instructions' => "Preheat the griddle.\n# Batter\nWhisk everything together.",
    ]);

    Native::visit('/recipes/1')
        ->assertSee('Dry')
        ->assertSee('Wet')
        ->assertSee('Batter')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'ingredient-0')
        ->tap('ingredient-1')
        ->assertSee('1 of 2')
        ->assertElement('row', fn (array $node): bool => ($node['ref'] ?? null) === 'step-2')
        ->assertMissingElement('row', fn (array $node): bool => ($node['ref'] ?? null) === 'step-3');
});

it('offers to add ingredients and steps when a recipe has none', function () {
    Recipe::find(5)->update(['ingredients' => null, 'instructions' => null]);

    Native::visit('/recipes/5')
        ->tap('recipe-add-steps')
        ->assertNavigatedTo('/recipes/5/edit');
});

it('opens a URL source in the in-app browser', function () {
    $bridge = Native::fakeBridge()->respondTo('Browser.OpenInApp', ['success' => true]);

    Native::visit('/recipes/2')->tap('recipe-source');

    $bridge->assertCalled('Browser.OpenInApp', fn (array $params): bool => $params['url'] === 'https://www.budgetbytes.com/weeknight-chili/');
});

it('shows a plain-text source without a link', function () {
    Native::visit('/recipes/3')
        ->assertSee('Grandma’s recipe card')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'recipe-source')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'recipe-source');
});

it('links a remix and its original recipe', function () {
    Native::visit('/recipes/3')
        ->assertSee('Remixes')
        ->tap('related-recipe-4')
        ->assertNavigatedTo('/recipes/4')
        ->follow()
        ->assertSee('Remixed from')
        ->tap('related-recipe-3')
        ->assertNavigatedTo('/recipes/3');
});

it('explains when a recipe does not exist', function () {
    Native::visit('/recipes/999')
        ->assertNavTitle('Recipe')
        ->assertSee('Recipe not found')
        ->assertMissingElement('scroll_view');
});

it('shows the synced recipe photo with an accessible description', function () {
    $recipe = Recipe::findOrFail(1);
    $recipe->update(['photo_url' => 'https://sunny.example/photos/1.jpg']);

    Native::visit('/recipes/1')
        ->assertElement('image', fn (array $node): bool => ($node['props']['src'] ?? null) === 'https://sunny.example/photos/1.jpg')
        ->assertAccessible();
});

it('omits the photo when the recipe has none', function () {
    Native::visit('/recipes/1')->assertMissingElement('image');
});

it('keeps a recipe’s edit action above the tab bar', function () {
    seedSunnyData();

    Native::visit('/recipes/1')
        ->assertElement('bottom_bar', fn (array $node): bool => str_contains(json_encode($node), '"ref":"recipe-edit"'))
        ->assertMissingElement('top_bar', fn (array $node): bool => str_contains(json_encode($node), 'top_bar_action'));
});

test('only a web address counts as a recipe source link', function (string $source, bool $isLink) {
    expect(Recipes::isSourceUrl($source))->toBe($isLink);
})->with([
    'https' => ['https://example.com/cake', true],
    'http' => ['http://example.com/cake', true],
    'another app' => ['x://y', false],
    'javascript' => ['javascript://%0aalert(1)', false],
    'a cookbook' => ['Grandma’s cookbook', false],
]);

it('says so and keeps the refused change when it can’t be discarded', function () {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
    Saloon::fake([SaveRecordRequest::class => MockResponse::make([], 403)]);
    Native::visit('/recipes/1/edit')->set('name', 'Unsaved')->tap('edit-recipe-submit');
    DB::statement("CREATE TRIGGER keep_queued_changes BEFORE DELETE ON sunny_pending_writes BEGIN SELECT RAISE(ABORT, 'disk I/O error'); END");

    Native::visit('/recipes/1')
        ->emitNative(ButtonPressed::class, ['index' => 1, 'label' => 'Discard', 'id' => 'discard-queued-change'])
        ->assertSee('Unable to discard this change on this phone. Try again.')
        ->assertSee('Not saved');

    expect(app(LocalChanges::class)->queued(Recipe::class, 1)['error'])->not->toBeNull()
        ->and(Recipe::find(1)->name)->toBe('Unsaved');
});
