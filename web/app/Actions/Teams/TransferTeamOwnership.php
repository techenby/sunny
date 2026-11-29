<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class TransferTeamOwnership
{
    public function handle(Team $team, User $owner, int $newOwnerId): void
    {
        DB::transaction(function () use ($team, $owner, $newOwnerId): void {
            $ownership = $team->memberships()
                ->where('user_id', $owner->id)
                ->lockForUpdate()
                ->first();

            throw_unless($ownership?->role === TeamRole::Owner, AuthorizationException::class, __('You no longer own this team.'));

            $team->memberships()
                ->where('user_id', $newOwnerId)
                ->where('role', '!=', TeamRole::Owner)
                ->firstOrFail()
                ->update(['role' => TeamRole::Owner]);

            $ownership->update(['role' => TeamRole::Admin]);
        });
    }
}
