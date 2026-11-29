<?php

use App\Actions\Routines\GenerateRoutineOccurrences;
use App\Enums\TeamRole;
use App\Enums\TimeOfDay;
use App\Models\KioskDevice;
use App\Models\Routine;
use App\Models\RoutineOccurrenceStep;
use App\Models\RoutineStep;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Date;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

test('renders successfully', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('kiosk.routines'))
        ->assertOk();

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->assertOk();
})->group('smoke');

$routineBoardUser = function (): array {
    $user = User::factory()->create();

    return [$user, $user->currentTeam];
};

test('it shows a column per routine, labelled with who owns it', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $other = User::factory()->memberOf($team)->create(['name' => 'Alice']);

    $mine = Routine::factory()->for($team)->daily()->assignedTo($user)
        ->timeOfDay(TimeOfDay::Morning)->create(['name' => 'Get ready']);
    $theirs = Routine::factory()->for($team)->daily()->assignedTo($other)
        ->timeOfDay(TimeOfDay::Afternoon)->create(['name' => 'Homework']);
    $shared = Routine::factory()->for($team)->daily()->household()
        ->timeOfDay(TimeOfDay::Evening)->create(['name' => 'Chores']);

    foreach ([$mine, $theirs, $shared] as $routine) {
        RoutineStep::factory()->for($routine)->create();
    }

    $columns = Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->get('columns');

    expect(collect($columns)->pluck('name')->all())
        ->toBe(['Get ready', 'Homework', 'Chores'])
        ->and(collect($columns)->pluck('assignee')->all())
        ->toBe([$user->name, 'Alice', __('Household')])
        ->and(collect($columns)->pluck('isHousehold')->all())
        ->toBe([false, false, true]);
});

test('two people with the same routine name each get their own column', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $other = User::factory()->memberOf($team)->create(['name' => 'Alice']);

    foreach ([$user, $other] as $member) {
        $routine = Routine::factory()->for($team)->daily()->assignedTo($member)->create(['name' => 'Morning']);
        RoutineStep::factory()->for($routine)->create();
    }

    $columns = Livewire::actingAs($user)->test('pages::kiosk.routines')->get('columns');

    expect($columns)->toHaveCount(2)
        ->and(collect($columns)->pluck('name')->all())->toBe(['Morning', 'Morning']);
});

test('a column counts completed steps', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $routine = Routine::factory()->for($team)->daily()->assignedTo($user)->create();
    RoutineStep::factory()->for($routine)->count(4)->create();

    $component = Livewire::actingAs($user)->test('pages::kiosk.routines');

    expect($component->get('columns')[0]['total'])->toBe(4)
        ->and($component->get('columns')[0]['completed'])->toBe(0);

    $step = RoutineOccurrenceStep::first();
    $component->call('setStepCompleted', $step->id, true);

    expect($component->get('columns')[0]['completed'])->toBe(1);
});

test('completing a step records the user and can be undone', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $routine = Routine::factory()->for($team)->daily()->household()->create();
    RoutineStep::factory()->for($routine)->create();

    $component = Livewire::actingAs($user)->test('pages::kiosk.routines');
    $step = RoutineOccurrenceStep::sole();

    $component->call('setStepCompleted', $step->id, true);
    expect($step->fresh()->isCompleted())->toBeTrue()
        ->and($step->fresh()->completed_by)->toBe($user->id);

    $component->call('setStepCompleted', $step->id, false);
    expect($step->fresh()->isCompleted())->toBeFalse();
});

test('completing an already completed step keeps who completed it', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $other = User::factory()->memberOf($team)->create();
    $routine = Routine::factory()->for($team)->daily()->household()->create();
    RoutineStep::factory()->for($routine)->create();

    $component = Livewire::actingAs($user)->test('pages::kiosk.routines');
    $step = RoutineOccurrenceStep::sole();
    $step->complete($other);

    $component->call('setStepCompleted', $step->id, true);

    expect($step->fresh()->completed_by)->toBe($other->id);
});

test('completing a step does not re-render the board', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $routine = Routine::factory()->for($team)->daily()->household()->create();
    RoutineStep::factory()->for($routine)->create();

    $component = Livewire::actingAs($user)->test('pages::kiosk.routines');

    $component->call('setStepCompleted', RoutineOccurrenceStep::sole()->id, true)
        ->assertRenderSkipped();
});

test('it will not toggle a step from another team', function () use ($routineBoardUser) {
    [$user] = $routineBoardUser();
    $routine = Routine::factory()->daily()->create();
    RoutineStep::factory()->for($routine)->create();

    resolve(GenerateRoutineOccurrences::class)->handle($routine->team);
    $step = RoutineOccurrenceStep::sole();

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->call('setStepCompleted', $step->id, true)
        ->assertNotFound();

    expect($step->fresh()->isCompleted())->toBeFalse();
});

test('columns are ordered by time of day', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();

    foreach ([TimeOfDay::Evening, TimeOfDay::Morning, TimeOfDay::Afternoon] as $timeOfDay) {
        $routine = Routine::factory()->for($team)->daily()->household()
            ->timeOfDay($timeOfDay)
            ->create(['name' => $timeOfDay->value]);

        RoutineStep::factory()->for($routine)->create();
    }

    $columns = Livewire::actingAs($user)->test('pages::kiosk.routines')->get('columns');

    expect(collect($columns)->pluck('name')->all())
        ->toBe(['morning', 'afternoon', 'evening']);
});

test('navigating changes the day and keeps completions apart', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $routine = Routine::factory()->for($team)->daily()->household()->create([
        'starts_on' => now()->subMonth(),
    ]);
    RoutineStep::factory()->for($routine)->create();

    $component = Livewire::actingAs($user)->test('pages::kiosk.routines');
    $component->call('setStepCompleted', RoutineOccurrenceStep::sole()->id, true);

    expect($component->get('columns')[0]['completed'])->toBe(1);

    $component->call('previous');

    expect($component->get('isToday'))->toBeFalse()
        ->and($component->get('columns')[0]['completed'])->toBe(0);

    $component->call('current');

    expect($component->get('isToday'))->toBeTrue()
        ->and($component->get('columns')[0]['completed'])->toBe(1);
});

test('a later day only lets a step ticked by mistake be unticked', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $routine = Routine::factory()->for($team)->daily()->household()->create(['starts_on' => now()->subMonth()]);
    RoutineStep::factory()->for($routine)->create(['name' => 'Water plants', 'position' => 1]);
    RoutineStep::factory()->for($routine)->create(['name' => 'Feed the cat', 'position' => 2]);
    resolve(GenerateRoutineOccurrences::class)->forDate($team, $team->today()->addDay());
    [$open, $ticked] = RoutineOccurrenceStep::query()->orderBy('id')->get()->all();
    $ticked->update(['completed_at' => now(), 'completed_by' => $user->id]);

    $component = Livewire::actingAs($user)->test('pages::kiosk.routines')->call('next');

    expect($component->get('isLater'))->toBeTrue()
        ->and(kioskCheckbox($component->html(), $open->id))->toContain('disabled')
        ->and(kioskCheckbox($component->html(), $ticked->id))->not->toContain('disabled');

    $component->call('setStepCompleted', $open->id, true)->assertHasErrors('completed');
    $component->call('setStepCompleted', $ticked->id, false)->assertHasNoErrors();

    expect($open->fresh()->isCompleted())->toBeFalse()
        ->and($ticked->fresh()->isCompleted())->toBeFalse();
});

function kioskCheckbox(string $html, int $stepId): string
{
    preg_match('/<ui-checkbox[^>]*wire:key="routine-occurrence-step-' . $stepId . '"[^>]*>/', $html, $matches);

    $tag = $matches[0] ?? throw new RuntimeException("No checkbox for step {$stepId}.");

    return preg_replace('/\sclass="[^"]*"/', '', $tag);
}

test('a day with no routines shows the empty state', function () use ($routineBoardUser) {
    $this->travelTo(Date::parse('2026-08-11 12:00')); // Tuesday
    [$user, $team] = $routineBoardUser();
    Routine::factory()->for($team)->weekly([Carbon::MONDAY])->create([
        'starts_on' => now()->subMonth(),
    ]);

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->assertSee(__('Nothing to do'));
});

test('a paused routine drops off the board', function () use ($routineBoardUser) {
    [$user, $team] = $routineBoardUser();
    $routine = Routine::factory()->for($team)->daily()->household()->create();
    RoutineStep::factory()->for($routine)->create();

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->assertSee($routine->name);

    $routine->update(['is_active' => false]);

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->assertSee(__('Nothing to do'));
});

$pairKioskToFirstTeam = function (): array {
    $user = User::factory()->create();
    $teamA = $user->currentTeam;
    $teamB = Team::factory()->create();
    $user->teams()->attach($teamB, ['role' => TeamRole::Member]);
    $device = KioskDevice::factory()->paired($user, $teamA)->create();

    session(['kiosk_device_id' => $device->id]);

    return [$user, $teamA, $teamB];
};

test('a kiosk cannot complete a routine step from another of the user\'s teams', function () use ($pairKioskToFirstTeam) {
    [$user, , $teamB] = $pairKioskToFirstTeam();
    $routine = Routine::factory()->for($teamB)->daily()->create();
    RoutineStep::factory()->for($routine)->create();

    resolve(GenerateRoutineOccurrences::class)->handle($teamB);
    $step = RoutineOccurrenceStep::sole();

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->call('setStepCompleted', $step->id, true)
        ->assertNotFound();

    expect($step->fresh()->isCompleted())->toBeFalse();
});

test('a kiosk keeps showing its own team routines after the user switches teams elsewhere', function () use ($pairKioskToFirstTeam) {
    [$user, $teamA, $teamB] = $pairKioskToFirstTeam();
    Routine::factory()->for($teamA)->daily()->create(['name' => 'Feed the cat']);
    Routine::factory()->for($teamB)->daily()->create(['name' => 'Water the office plants']);

    $user->switchTeam($teamB);

    Livewire::actingAs($user->fresh())
        ->test('pages::kiosk.routines')
        ->assertSee('Feed the cat')
        ->assertDontSee('Water the office plants');
});

test('a date that is not a date falls back to today', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test('pages::kiosk.routines')
        ->set('focusedDate', 'not-a-date')
        ->assertOk();
});
