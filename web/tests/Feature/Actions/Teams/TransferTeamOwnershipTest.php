<?php

use App\Actions\Teams\TransferTeamOwnership;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

test('it hands the team to another member and makes the old owner an admin', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    (new TransferTeamOwnership)->handle($team, $owner, $member->id);

    expect($member->fresh()->teamRole($team))->toBe(TeamRole::Owner)
        ->and($owner->fresh()->teamRole($team))->toBe(TeamRole::Admin);
});

test('it refuses when the owner has already handed the team over', function () {
    $owner = User::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($first, ['role' => TeamRole::Member->value]);
    $team->members()->attach($second, ['role' => TeamRole::Member->value]);

    (new TransferTeamOwnership)->handle($team, $owner, $first->id);

    expect(fn () => (new TransferTeamOwnership)->handle($team, $owner, $second->id))
        ->toThrow(AuthorizationException::class, 'You no longer own this team.');

    expect($first->fresh()->teamRole($team))->toBe(TeamRole::Owner)
        ->and($second->fresh()->teamRole($team))->toBe(TeamRole::Member)
        ->and($owner->fresh()->teamRole($team))->toBe(TeamRole::Admin);
});
