<?php

namespace App\Actions;

use App\Http\Integrations\Sunny\Requests\CopyRecipeRequest;
use App\Http\Integrations\Sunny\SunnyAuth;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SyncedKind;
use App\Models\Team;
use UnexpectedValueException;

class CopyRecipeToTeam
{
    public function __construct(
        private readonly SunnyAuth $auth,
        private readonly SunnyStore $store,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Team $from, int $recipeId, Team $to, string $clientUuid): array
    {
        $record = $this->auth->authenticatedConnector()
            ->send(new CopyRecipeRequest($from->slug, $recipeId, $to->id, $clientUuid))
            ->json('data');

        if (! is_array($record) || ! is_int($record['id'] ?? null) || $record['id'] <= 0 || ($record['team_id'] ?? null) !== $to->id) {
            throw new UnexpectedValueException('The server didn’t confirm the copy.');
        }

        $this->store->saveRecord(SyncedKind::Recipes, $record);

        return $record;
    }
}
