<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferTeamOwnership
{
    public function handle(Team $team, User $owner, int $newOwnerId): void
    {
        DB::transaction(function () use ($team, $owner, $newOwnerId): void {
            $team->memberships()
                ->where('user_id', $newOwnerId)
                ->where('role', '!=', TeamRole::Owner)
                ->firstOrFail()
                ->update(['role' => TeamRole::Owner]);

            $team->memberships()
                ->where('user_id', $owner->id)
                ->firstOrFail()
                ->update(['role' => TeamRole::Admin]);
        });
    }
}
