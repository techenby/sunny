<?php

use App\Actions\Routines\GenerateRoutineOccurrences;
use App\Models\Routine;
use App\Models\RoutineOccurrenceStep;
use App\Models\RoutineStep;
use App\Models\User;

use function Pest\Laravel\actingAs;

test('a step ticked by mistake on a later day can be unticked, and then stays unticked', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;
    $routine = Routine::factory()->for($team)->daily()->household()->create(['starts_on' => now()->subMonth()]);
    RoutineStep::factory()->for($routine)->create(['name' => 'Water plants']);
    resolve(GenerateRoutineOccurrences::class)->forDate($team, $team->today()->addDay());
    $step = RoutineOccurrenceStep::sole();
    $step->update(['completed_at' => now(), 'completed_by' => $user->id]);

    actingAs($user);

    $page = visit(route('kiosk.routines', absolute: false));

    $page->click('button[wire\\:click="next"]')
        ->assertSee('Water plants')
        ->assertScript("document.querySelector('ui-checkbox[value=\"{$step->id}\"]').hasAttribute('disabled')", false)
        ->click("ui-checkbox[value=\"{$step->id}\"]")
        ->wait(0.5)
        ->assertScript("document.querySelector('ui-checkbox[value=\"{$step->id}\"]').hasAttribute('disabled')", true)
        ->assertNoJavaScriptErrors();

    expect($step->fresh()->isCompleted())->toBeFalse();
});
