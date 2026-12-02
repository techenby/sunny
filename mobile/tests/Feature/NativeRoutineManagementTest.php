<?php

use App\Enums\RoutineFrequency;
use App\Enums\TimeOfDay;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Requests\SaveRecordRequest;
use App\Http\Integrations\Sunny\SunnyWrites;
use App\Models\Routine;
use App\Models\RoutineOccurrence;
use App\Models\RoutineOccurrenceStep;
use App\Models\RoutineStep;
use App\Models\Team;
use App\NativeComponents\CreateRoutine;
use App\NativeComponents\EditRoutine;
use App\NativeComponents\Routines;
use Native\Mobile\Events\Alert\ButtonPressed;
use Native\Mobile\Testing\Native;
use Saloon\Http\Faking\MockResponse;

beforeEach(fn () => seedSunnyData());

it('opens every routine from today’s routines', function () {
    Native::visit('/today')
        ->tap('all-routines')
        ->assertNavigatedTo('/routines')
        ->follow()
        ->assertScreen(Routines::class)
        ->assertNavTitle('All routines');
});

it('lists every routine by time of day with its schedule', function () {
    $screen = Native::visit('/routines')
        ->assertSee('Morning · Every day · 3 steps')
        ->assertSee('Evening · Sun, Mon, Tue, Wed, Thu · 2 steps')
        ->assertSee('Anytime · Monthly on the 2nd · Paused · 0 steps')
        ->assertMissingElement('column', fn (array $node): bool => str_ends_with($node['ref'] ?? '', '-owner'))
        ->assertAccessible();

    expect(array_column($screen->get('routines'), 'name'))->toBe(['Get ready', 'Bedtime', 'Take out trash']);
});

it('shows who each routine is assigned to when the team has several members', function () {
    seedSunnyMembers();
    Routine::find(3)->update(['user_id' => 99]);

    Native::visit('/routines')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'all-routines-2-owner'
            && ($node['props']['a11y_label'] ?? null) === 'Sam Swick')
        ->assertSee('SS')
        ->assertSee('Sam’s · Evening · Sun, Mon, Tue, Wed, Thu · 2 steps')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'all-routines-1-owner'
            && ($node['props']['a11y_label'] ?? null) === 'Household')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'all-routines-3-owner'
            && ($node['props']['a11y_label'] ?? null) === 'Household')
        ->assertSee('Anytime · Monthly on the 2nd · Paused · 0 steps')
        ->assertAccessible();
});

it('filters routines by name as you search', function () {
    Native::visit('/routines')
        ->input('updateSearch', ' BED ')
        ->assertSee('Bedtime')
        ->assertDontSee('Get ready')
        ->input('updateSearch', 'laundry')
        ->assertSee('No routines match “laundry”');
});

it('explains how to start when the team has no routines', function () {
    Routine::query()->delete();

    Native::visit('/routines')->assertSee('No routines yet');
});

it('shows a routine’s schedule and steps in order', function () {
    $screen = Native::visit('/routines/1')
        ->assertNavTitle('Get ready')
        ->assertSee('Morning · Every day')
        ->assertAccessible();

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Make bed', 'Feed the cat', 'Water plants']);
});

it('shows a routine without steps', function () {
    Native::visit('/routines/3')->assertSee('This routine has no steps.');
});

it('shows a missing routine', function () {
    Native::visit('/routines/99')->assertSee('Routine not found');
});

it('adds a step to the end of a routine', function () {
    $screen = Native::visit('/routines/2')
        ->submit('routine-new-step', '  Read a story ')
        ->assertSee('Read a story')
        ->assertSet('newStep', '');

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Pajamas', 'Brush teeth', 'Read a story'])
        ->and(RoutineStep::find(-1)->only('routine_id', 'name', 'position'))->toBe(['routine_id' => 2, 'name' => 'Read a story', 'position' => 3])
        ->and(app(LocalChanges::class)->queued(RoutineStep::class, -1))->toBe(['error' => null]);
});

it('ignores a blank step and rejects one that is too long', function () {
    Native::visit('/routines/2')
        ->submit('routine-new-step', '   ')
        ->submit('routine-new-step', str_repeat('a', 256))
        ->assertSee('The step is too long (255 characters max).');

    expect(RoutineStep::where('routine_id', 2)->count())->toBe(2)->and(app(LocalChanges::class)->hasUnsent(Routine::class, 2))->toBeFalse();
});

it('renames a step in a sheet and queues the change', function () {
    $screen = Native::visit('/routines/2')
        ->tap('routine-step-22-edit')
        ->assertSet('editingName', 'Brush teeth')
        ->assertElement('bottom_sheet', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-rename-sheet' && $node['props']['visible'] === true)
        ->assertAccessible()
        ->set('editingName', '  Floss and brush ')
        ->tap('routine-rename-save')
        ->assertSee('Floss and brush')
        ->assertSet('editingStepId', null);

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Pajamas', 'Floss and brush'])
        ->and(RoutineStep::find(22)->only('routine_id', 'name', 'position'))->toBe(['routine_id' => 2, 'name' => 'Floss and brush', 'position' => 2])
        ->and(app(LocalChanges::class)->queued(RoutineStep::class, 22))->toBe(['error' => null]);
});

it('opens the rename sheet from the step’s menu and saves from the keyboard', function () {
    Native::visit('/routines/2')
        ->tap('routine-step-22-rename')
        ->assertSet('editingStepId', 22)
        ->submit('routine-rename-name', 'Floss')
        ->assertSet('editingStepId', null)
        ->assertSee('Floss');

    expect(RoutineStep::find(22)->name)->toBe('Floss');
});

it('keeps the rename sheet open with an error when the name is blank or too long', function () {
    Native::visit('/routines/2')
        ->tap('routine-step-22-edit')
        ->set('editingName', '   ')
        ->tap('routine-rename-save')
        ->assertSet('editingStepId', 22)
        ->assertElement('outlined_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-rename-name'
            && ($node['props']['is_error'] ?? null) === true
            && ($node['props']['supporting'] ?? null) === 'Give the step a name.')
        ->set('editingName', str_repeat('a', 256))
        ->tap('routine-rename-save')
        ->assertSet('editingStepId', 22)
        ->assertSet('stepError', 'The step is too long (255 characters max).')
        ->assertSet('error', '');

    expect(RoutineStep::find(22)->name)->toBe('Brush teeth')->and(app(LocalChanges::class)->hasUnsent(Routine::class, 2))->toBeFalse();
});

it('closes the rename sheet without saving by the x, by swiping down, or with the name unchanged', function () {
    Native::visit('/routines/2')
        ->tap('routine-step-22-edit')->set('editingName', 'Floss')->tap('routine-rename-close')->assertSet('editingStepId', null)
        ->tap('routine-step-22-edit')->set('editingName', 'Floss')->dismissSheet('routine-rename-sheet')->assertSet('editingStepId', null)
        ->tap('routine-step-22-edit')->tap('routine-rename-save')->assertSet('editingStepId', null)
        ->assertSee('Brush teeth');

    expect(RoutineStep::find(22)->name)->toBe('Brush teeth')->and(app(LocalChanges::class)->hasUnsent(Routine::class, 2))->toBeFalse();
});

it('leaves no text field in the step rows, only Add a step', function () {
    Native::visit('/routines/2')
        ->tap('routine-step-22-edit')
        ->assertMissingElement('bare_text_input', fn (array $node): bool => str_starts_with($node['ref'] ?? '', 'routine-step-'))
        ->assertElement('bare_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-new-step');
});

it('folds a rename into a step that has not reached Sunny yet', function () {
    Native::visit('/routines/2')
        ->submit('routine-new-step', 'Story')
        ->tap('routine-step--1-edit')
        ->submit('routine-rename-name', 'Read a story');

    expect(RoutineStep::find(-1)->only('routine_id', 'name'))->toBe(['routine_id' => 2, 'name' => 'Read a story'])
        ->and(app(LocalChanges::class)->queued(RoutineStep::class, -1))->toBe(['error' => null]);
});

it('removes a step and queues its deletion', function () {
    $screen = Native::visit('/routines/2')->tap('routine-step-22-remove')->assertDontSee('Brush teeth');

    expect(RoutineStep::find(22))->toBeNull()
        ->and(app(LocalChanges::class)->queued(RoutineStep::class, 22))->toBe(['error' => null])
        ->and(array_column($screen->get('steps'), 'name'))->toBe(['Pajamas']);
});

it('puts Rename and Delete step in each step’s menu, and renames from it', function () {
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

    $screen = Native::visit('/routines/2')->assertAccessible();

    expect($menu($screen->tree(), 'routine-step-22-more'))->toBe([['Rename', false], ['Delete step', true]]);

    $screen->tap('routine-step-22-rename')->assertSet('editingStepId', 22);
});

it('removes a step that never reached Sunny without queueing anything', function () {
    Native::visit('/routines/2')->submit('routine-new-step', 'Story')->tap('routine-step--1-remove')->assertDontSee('Story');

    expect(RoutineStep::find(-1))->toBeNull()
        ->and(app(LocalChanges::class)->queued(RoutineStep::class, -1))->toBeNull()
        ->and(app(LocalChanges::class)->hasUnsent(Routine::class, 2))->toBeFalse();
});

it('starts and stops reordering a routine’s steps', function () {
    Native::visit('/routines/1')
        ->assertSee('Steps (3)')
        ->tap('routine-reorder')
        ->assertSet('reordering', true)
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-step-12-up')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-step-12-more')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-reorder')
        ->assertAccessible()
        ->tap('routine-reorder-done')
        ->assertSet('reordering', false)
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-step-12-more');

    expect(app(LocalChanges::class)->hasUnsent(Routine::class, 1))->toBeFalse();
});

it('offers reordering only when a routine has two or more steps', function () {
    Native::visit('/routines/3')->assertSee('Steps')->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-reorder');
    Native::visit('/routines/2')->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-reorder');
});

it('moves steps up and down without moving past either end', function () {
    $screen = Native::visit('/routines/1')
        ->tap('routine-reorder')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-step-11-up')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'routine-step-13-down')
        ->tap('routine-step-13-up')
        ->assertSet('movedStepId', 13);

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Make bed', 'Water plants', 'Feed the cat']);

    $screen->call('moveStepUp', 11)->call('moveStepDown', 12)->tap('routine-step-13-up');

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Water plants', 'Make bed', 'Feed the cat'])
        ->and(RoutineStep::find(13)->position)->toBe(3)
        ->and(app(LocalChanges::class)->hasUnsent(Routine::class, 1))->toBeFalse();
});

it('saves the new order once, when Done is tapped', function () {
    $screen = Native::visit('/routines/1')
        ->tap('routine-reorder')
        ->tap('routine-step-13-up')
        ->tap('routine-step-13-up')
        ->tap('routine-step-11-down')
        ->tap('routine-step-12-down')
        ->tap('routine-reorder-done')
        ->assertSet('reordering', false);

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Water plants', 'Make bed', 'Feed the cat'])
        ->and(RoutineStep::whereIn('id', [11, 12, 13])->orderBy('position')->pluck('position', 'id')->all())->toBe([13 => 1, 11 => 2, 12 => 3])
        ->and(app(LocalChanges::class)->queued(Routine::class, 1))->toBe(['error' => null]);
    expect(array_column(Native::visit('/routines/1')->get('steps'), 'name'))->toBe(['Water plants', 'Make bed', 'Feed the cat']);
});

it('saves nothing when the steps end up in their original order', function () {
    Native::visit('/routines/1')
        ->tap('routine-reorder')
        ->tap('routine-step-12-up')
        ->tap('routine-step-12-down')
        ->tap('routine-reorder-done');

    expect(RoutineStep::where('routine_id', 1)->orderBy('position')->pluck('id')->all())->toBe([11, 12, 13])
        ->and(app(LocalChanges::class)->hasUnsent(Routine::class, 1))->toBeFalse();
});

it('discards moves when leaving without tapping Done', function () {
    Native::visit('/routines/1')
        ->tap('routine-reorder')
        ->tap('routine-step-13-up')
        ->tap('routine-step-13-up')
        ->call('back')
        ->assertWentBack();

    expect(array_column(Native::visit('/routines/1')->assertSet('reordering', false)->get('steps'), 'name'))->toBe(['Make bed', 'Feed the cat', 'Water plants'])
        ->and(RoutineStep::find(13)->position)->toBe(3)
        ->and(app(LocalChanges::class)->hasUnsent(Routine::class, 1))->toBeFalse();
});

it('keeps a step added while reordering at the end, and saves its place in the order', function () {
    $screen = Native::visit('/routines/2')
        ->tap('routine-reorder')
        ->submit('routine-new-step', 'Read a story')
        ->tap('routine-step--1-up')
        ->tap('routine-reorder-done');

    expect(array_column($screen->get('steps'), 'name'))->toBe(['Pajamas', 'Read a story', 'Brush teeth'])
        ->and(RoutineStep::where('routine_id', 2)->orderBy('position')->pluck('id')->all())->toBe([21, -1, 22])
        ->and(app(LocalChanges::class)->queued(Routine::class, 2))->toBe(['error' => null]);
});

it('asks before deleting a routine', function () {
    Native::visit('/routines/1')
        ->tap('delete-routine')
        ->assertNativeCalled('Dialog.Alert', fn (array $params): bool => $params['id'] === 'delete-routine')
        ->emitNative(ButtonPressed::class, ['index' => 0, 'label' => 'Cancel', 'id' => 'delete-routine'])
        ->assertNoNavigation();

    expect(Routine::find(1))->not->toBeNull()->and(app(LocalChanges::class)->hasUnsent(Routine::class, 1))->toBeFalse();
});

it('deletes a routine with its steps and today’s progress once confirmed', function () {
    Native::visit('/today')->tap('routine-step-12');

    Native::visit('/routines/1')
        ->tap('delete-routine')
        ->emitNative(ButtonPressed::class, ['index' => 1, 'label' => 'Delete', 'id' => 'delete-routine'])
        ->assertWentBack();

    expect(Routine::find(1))->toBeNull()
        ->and(RoutineStep::where('routine_id', 1)->count())->toBe(0)
        ->and(RoutineOccurrence::where('routine_id', 1)->count())->toBe(0)
        ->and(RoutineOccurrenceStep::find(12))->toBeNull()
        ->and(app(LocalChanges::class)->queued(Routine::class, 1))->toBe(['error' => null]);
    Native::visit('/today')->assertDontSee('Get ready');
});

it('opens the create screen from every routine', function () {
    Native::visit('/routines')
        ->tap('New routine')
        ->assertNavigatedTo('/routines/create')
        ->follow()
        ->assertScreen(CreateRoutine::class)
        ->assertNavTitle('New routine')
        ->assertSet('timeOfDayOptions', ['Morning', 'Afternoon', 'Evening', 'Anytime'])
        ->assertSet('frequencyOptions', ['Daily', 'Weekly', 'Monthly'])
        ->assertDontSee('On these days')
        ->assertAccessible();
});

it('offers time of day and repeats as dropdowns', function () {
    Native::visit('/routines/create')
        ->assertMissingElement('button_group')
        ->assertElement('select', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-time-of-day'
            && $node['props']['label'] === 'Time of day'
            && $node['props']['value'] === 'Morning'
            && $node['props']['options'] === ['Morning', 'Afternoon', 'Evening', 'Anytime'])
        ->assertElement('select', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-frequency'
            && $node['props']['label'] === 'Repeats'
            && $node['props']['value'] === 'Daily'
            && $node['props']['options'] === ['Daily', 'Weekly', 'Monthly'])
        ->select('create-routine-time-of-day', 'Anytime')
        ->assertSet('timeOfDayIndex', 3)
        ->assertElement('select', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-time-of-day' && $node['props']['value'] === 'Anytime')
        ->select('create-routine-time-of-day', 'Midnight')
        ->assertSet('timeOfDayIndex', 3)
        ->call('chooseTimeOfDay', 9)
        ->assertSet('timeOfDayIndex', 3)
        ->call('chooseFrequency', -1)
        ->assertSet('frequencyIndex', 0);
});

it('creates a weekly routine on the phone and opens it', function () {
    Native::visit('/routines/create')
        ->input('create-routine-name', ' Gym ')
        ->select('create-routine-time-of-day', 'Afternoon')
        ->select('create-routine-frequency', 'Weekly')
        ->assertSee('On these days')
        ->toggle('create-routine-weekday-5', true)
        ->toggle('create-routine-weekday-1', true)
        ->toggle('create-routine-weekday-3', true)
        ->toggle('create-routine-weekday-5', false)
        ->tap('create-routine-submit')
        ->assertSet('error', '')
        ->assertReplacedWith('/routines/-1');

    expect(Routine::find(-1)->only('team_id', 'name', 'time_of_day', 'frequency', 'weekdays', 'day_of_month', 'starts_on', 'is_active'))->toBe([
        'team_id' => 1, 'name' => 'Gym', 'time_of_day' => TimeOfDay::Afternoon, 'frequency' => RoutineFrequency::Weekly, 'weekdays' => [1, 3], 'day_of_month' => null, 'starts_on' => now()->toDateString(), 'is_active' => true,
    ])->and(app(LocalChanges::class)->queued(Routine::class, -1))->toBe(['error' => null]);
    Native::visit('/routines/-1')
        ->assertSee('Afternoon · Mon, Wed')
        ->assertSee('This routine has no steps.')
        ->assertDontSee('syncing with Sunny');
});

it('creates a paused monthly routine', function () {
    Native::visit('/routines/create')
        ->set('name', 'Pay bills')
        ->set('frequencyIndex', 2)
        ->set('dayOfMonth', ' 31 ')
        ->set('isActive', false)
        ->tap('create-routine-submit')
        ->assertReplacedWith('/routines/-1');

    expect(Routine::find(-1)->only('frequency', 'weekdays', 'day_of_month', 'is_active'))->toBe(['frequency' => RoutineFrequency::Monthly, 'weekdays' => null, 'day_of_month' => 31, 'is_active' => false]);
    Native::visit('/routines/-1')->assertSee('Morning · Monthly on the 31st · Paused');
});

it('refuses to save an incomplete routine', function (array $changes, string $message) {
    $screen = Native::visit('/routines/create')->set('name', 'Chores');

    foreach ($changes as $property => $value) {
        $screen->set($property, $value);
    }

    $screen->tap('create-routine-submit')->assertNoNavigation()->assertSee($message);

    expect(Routine::find(-1))->toBeNull()->and(Routine::count())->toBe(3);
})->with([
    'blank name' => [['name' => '   '], 'Give the routine a name.'],
    'long name' => [['name' => str_repeat('a', 256)], 'The name is too long (255 characters max).'],
    'weekly without days' => [['frequencyIndex' => 1], 'Choose at least one day.'],
    'monthly without a day' => [['frequencyIndex' => 2], 'Enter a day of the month from 1 to 31.'],
    'monthly past the 31st' => [['frequencyIndex' => 2, 'dayOfMonth' => '32'], 'Enter a day of the month from 1 to 31.'],
]);

it('edits a routine and shows the change on today’s routines', function () {
    Native::visit('/routines/2')
        ->tap('edit-routine')
        ->assertNavigatedTo('/routines/2/edit')
        ->follow()
        ->assertScreen(EditRoutine::class)
        ->assertSet('name', 'Bedtime')
        ->assertSet('timeOfDayIndex', 2)
        ->assertSet('frequencyIndex', 1)
        ->assertSet('weekdays', [0, 1, 2, 3, 4])
        ->set('name', 'Lights out')
        ->set('frequencyIndex', 0)
        ->tap('edit-routine-submit')
        ->assertWentBack();

    expect(Routine::find(2)->only('name', 'time_of_day', 'frequency', 'weekdays', 'day_of_month', 'starts_on', 'is_active', 'user_id'))->toBe([
        'name' => 'Lights out', 'time_of_day' => TimeOfDay::Evening, 'frequency' => RoutineFrequency::Daily, 'weekdays' => null, 'day_of_month' => null, 'starts_on' => '2026-09-01', 'is_active' => true, 'user_id' => 7,
    ])->and(app(LocalChanges::class)->queued(Routine::class, 2))->toBe(['error' => null]);
    Native::visit('/today')->assertSee('Lights out')->assertDontSee('Bedtime');
});

it('starts a new routine today by default', function () {
    $this->travelTo('2026-11-16 09:00');

    Native::visit('/routines/create')
        ->assertSet('startsOn', '2026-11-16')
        ->assertSet('showStartsOnPicker', false)
        ->assertSee('Starts on')
        ->assertSee('Monday, November 16')
        ->assertMissingElement('date_picker')
        ->assertDontSee('It’ll show up on Today');
});

it('picks a later start date for a new routine and sends it to Sunny', function () {
    $this->travelTo('2026-11-16 09:00');

    Native::visit('/routines/create')
        ->set('name', 'Change the furnace filter')
        ->set('frequencyIndex', 2)
        ->set('dayOfMonth', '1')
        ->tap('create-routine-starts-on')
        ->assertSet('showStartsOnPicker', true)
        ->assertPicker('Starts on', 'date')
        ->assertPickerValue('Starts on', '2026-11-16')
        ->pickDate('create-routine-starts-on-calendar', '2026-12-01')
        ->assertSet('startsOn', '2026-12-01')
        ->assertSet('showStartsOnPicker', false)
        ->assertSee('Tuesday, December 1')
        ->assertSee('It’ll show up on Today from December 1.')
        ->assertAccessible()
        ->tap('create-routine-submit')
        ->assertReplacedWith('/routines/-1');

    expect(Routine::find(-1)->only('frequency', 'day_of_month', 'starts_on'))->toBe(['frequency' => RoutineFrequency::Monthly, 'day_of_month' => 1, 'starts_on' => '2026-12-01']);
});

it('describes the start date and only hints at dates after today', function (string $date, string $label, ?string $hint) {
    $this->travelTo('2026-11-16 09:00');

    $screen = Native::visit('/routines/create')
        ->call('chooseStartsOn', $date)
        ->assertSee($label);

    $hint === null
        ? $screen->assertMissingElement('row', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-starts-on-hint')
        : $screen->assertSee($hint);
})->with([
    'today' => ['2026-11-16', 'Monday, November 16', null],
    'in the past' => ['2026-11-01', 'Sunday, November 1', null],
    'tomorrow' => ['2026-11-17', 'Tuesday, November 17', 'It’ll show up on Today from November 17.'],
    'next year' => ['2027-01-05', 'Tuesday, January 5, 2027', 'It’ll show up on Today from January 5, 2027.'],
]);

it('keeps the start date when the picker is dismissed or sends something that isn’t a date', function () {
    Native::visit('/routines/create')
        ->tap('create-routine-starts-on')
        ->call('chooseStartsOn', '2026-02-30')
        ->call('chooseStartsOn', 'tomorrow')
        ->assertSet('startsOn', now()->toDateString())
        ->assertSet('showStartsOnPicker', true)
        ->dismissSheet('create-routine-starts-on-picker')
        ->assertSet('showStartsOnPicker', false)
        ->assertSet('startsOn', now()->toDateString());
});

it('moves a routine’s start date later and hides it from today until then', function () {
    $startsOn = now()->addDays(3);

    Native::visit('/routines/2/edit')
        ->assertSet('startsOn', '2026-09-01')
        ->assertSee('Tuesday, September 1')
        ->tap('edit-routine-starts-on')
        ->assertPickerValue('Starts on', '2026-09-01')
        ->pickDate('edit-routine-starts-on-calendar', $startsOn)
        ->assertSee('It’ll show up on Today from '.$startsOn->format('F j').'.')
        ->tap('edit-routine-submit')
        ->assertWentBack();

    expect(Routine::find(2)->starts_on)->toBe($startsOn->toDateString())
        ->and(app(LocalChanges::class)->queued(Routine::class, 2))->toBe(['error' => null]);
    Native::visit('/today')->assertSee('Get ready')->assertDontSee('Bedtime');
});

it('fills in a monthly routine’s day when editing', function () {
    Native::visit('/routines/3/edit')
        ->assertSet('frequencyIndex', 2)
        ->assertSet('dayOfMonth', '2')
        ->assertSet('isActive', false)
        ->assertSee('Day of the month');
});

it('shows a missing routine when editing', function () {
    Native::visit('/routines/99/edit')->assertSee('Routine not found');
});

it('leaves out the assignee picker for a team with one member and assigns them new routines', function () {
    Team::find(1)->update(['members' => [['id' => 7, 'name' => 'Sam Swick', 'initials' => 'SS']]]);

    Native::visit('/routines/create')
        ->assertDontSee('Assigned to')
        ->set('name', 'Stretch')
        ->tap('create-routine-submit')
        ->assertReplacedWith('/routines/-1');

    expect(Routine::find(-1)->user_id)->toBe(7)
        ->and(app(LocalChanges::class)->queued(Routine::class, -1))->toBe(['error' => null]);
});

it('keeps a routine’s assignee when a team with one member edits it', function () {
    Team::find(1)->update(['members' => [['id' => 7, 'name' => 'Sam Swick', 'initials' => 'SS']]]);

    Native::visit('/routines/1/edit')->assertDontSee('Assigned to')->set('name', 'Wake up')->tap('edit-routine-submit');

    expect(Routine::find(1)->only('name', 'user_id'))->toBe(['name' => 'Wake up', 'user_id' => null]);

    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
    Saloon::fake([SaveRecordRequest::class => fn (): MockResponse => MockResponse::make(['data' => Routine::find(1)->toArray()])]);
    app(SunnyWrites::class)->push();

    Saloon::assertSent(fn (SaveRecordRequest $request): bool => ! array_key_exists('user_id', $request->body()->all()));
});

it('offers the household and each member as assignees of a new routine', function () {
    seedSunnyMembers();

    Native::visit('/routines/create')
        ->assertSee('Assigned to')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-owner-0'
            && ($node['props']['a11y_label'] ?? null) === 'Household, selected')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-owner-1'
            && ($node['props']['a11y_label'] ?? null) === 'Andy Swick')
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'create-routine-owner-7'
            && ($node['props']['a11y_label'] ?? null) === 'Sam Swick')
        ->call('chooseOwner', 99)
        ->assertSet('userId', null)
        ->assertAccessible();
});

it('creates a routine for the household or for one member', function (?string $tap, ?int $userId) {
    seedSunnyMembers();

    $screen = Native::visit('/routines/create')->set('name', 'Stretch');
    if ($tap !== null) {
        $screen->tap($tap);
    }
    $screen->tap('create-routine-submit')->assertReplacedWith('/routines/-1');

    expect(Routine::find(-1)->only('name', 'time_of_day', 'frequency', 'weekdays', 'day_of_month', 'starts_on', 'is_active', 'user_id'))->toBe([
        'name' => 'Stretch', 'time_of_day' => TimeOfDay::Morning, 'frequency' => RoutineFrequency::Daily, 'weekdays' => null, 'day_of_month' => null, 'starts_on' => now()->toDateString(), 'is_active' => true, 'user_id' => $userId,
    ])->and(app(LocalChanges::class)->queued(Routine::class, -1))->toBe(['error' => null]);
})->with([
    'household' => [null, null],
    'a member' => ['create-routine-owner-1', 1],
    'back to the household' => ['create-routine-owner-0', null],
]);

it('changes who a routine is assigned to and shows it on today’s routines', function (int $routineId, string $tap, ?int $userId, string $subtitle) {
    seedSunnyMembers();

    Native::visit("/routines/{$routineId}/edit")
        ->tap($tap)
        ->tap('edit-routine-submit')
        ->assertWentBack();

    expect(Routine::find($routineId)->user_id)->toBe($userId)
        ->and(app(LocalChanges::class)->queued(Routine::class, $routineId))->toBe(['error' => null]);
    Native::visit('/today')->assertElement('text', fn (array $node): bool => ($node['ref'] ?? null) === "routine-{$routineId}-subtitle"
        && ($node['props']['text'] ?? null) === $subtitle);
})->with([
    'household to a member' => [1, 'edit-routine-owner-1', 1, 'Andy’s · Morning · 1 of 3'],
    'member to the household' => [2, 'edit-routine-owner-0', null, 'Evening · 0 of 2'],
]);

it('fills in a routine’s assignee when editing, falling back to the household for one who left', function (?int $stored, ?int $expected, string $selected) {
    seedSunnyMembers();
    Routine::find(2)->update(['user_id' => $stored]);

    Native::visit('/routines/2/edit')
        ->assertSet('userId', $expected)
        ->assertElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === $selected
            && str_ends_with($node['props']['a11y_label'] ?? '', ', selected'))
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['ref'] ?? null) === 'edit-routine-owner-99');
})->with([
    'a member' => [7, 7, 'edit-routine-owner-7'],
    'the household' => [null, null, 'edit-routine-owner-0'],
    'someone who left' => [99, null, 'edit-routine-owner-0'],
]);
