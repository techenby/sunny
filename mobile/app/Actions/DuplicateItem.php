<?php

namespace App\Actions;

use App\Http\Integrations\Sunny\Requests\DuplicateItemRequest;
use App\Http\Integrations\Sunny\SunnyAuth;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SyncedKind;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

class DuplicateItem
{
    public const MAX_COPIES = 25;

    public function __construct(
        private readonly SunnyAuth $auth,
        private readonly SunnyStore $store,
    ) {}

    public function handle(Team $team, int $itemId, int $count, ?string $clientUuid = null): int
    {
        $records = $this->auth->authenticatedConnector()
            ->send(new DuplicateItemRequest($team->slug, $itemId, $count, $clientUuid))
            ->json('data');

        $copies = collect(is_array($records) ? $records : [])
            ->filter(fn (mixed $record): bool => is_array($record) && is_int($record['id'] ?? null) && $record['id'] > 0 && ($record['team_id'] ?? null) === $team->id)
            ->values();

        throw_if($copies->isEmpty(), UnexpectedValueException::class, 'The server didn’t confirm the copies.');

        DB::transaction(fn () => $copies->each(fn (array $record) => $this->store->saveRecord(SyncedKind::Items, $record)));

        return $copies->count();
    }
}
