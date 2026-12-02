<?php

namespace App\Http\Integrations\Sunny;

use App\Enums\TeamRole;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Invitation;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\PendingWrite;
use App\Models\Recipe;
use App\Models\Routine;
use App\Models\RoutineOccurrence;
use App\Models\RoutineOccurrenceStep;
use App\Models\RoutineStep;
use App\Models\ScanDraft;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SunnyStore
{
    public const ROUTINE_DAYS_KEPT = 7;

    public function lastSyncedAt(): ?string
    {
        return DB::table('sunny_sync_states')->where('server', self::server())->value('synced_at');
    }

    public function isStale(): bool
    {
        $fetchedAt = DB::table('sunny_sync_states')->where('server', self::server())->value('fetched_at');

        return $fetchedAt === null || CarbonImmutable::parse($fetchedAt)->lessThan(now()->subMinutes(5));
    }

    /** @param array{teams: array, recipes: array, items: array, checklists: array, checklist_items: array, routines: array, routine_steps: array, routine_occurrences: array, synced_at: string} $snapshot */
    public function applySnapshot(array $snapshot): void
    {
        DB::transaction(function () use ($snapshot): void {
            $teams = collect($snapshot['teams'])->filter(fn (array $team): bool => empty($team['deleted_at']));
            $teamIds = $teams->pluck('id');
            Team::query()->where('server', '!=', self::server())->delete();
            Team::query()->whereNotIn('id', $teamIds)->delete();
            PendingWrite::query()->where(fn ($query) => $query->where('server', '!=', self::server())->orWhereNotIn('team_id', $teamIds))->delete();
            $pending = PendingWrite::query()->forCurrentServer()->get();

            foreach ($teams as $team) {
                $this->saveTeam($team);
            }

            if (! Team::query()->where('server', self::server())->where('is_active', true)->exists()) {
                ($this->personalTeam() ?? Team::query()->where('server', self::server())->orderBy('id')->first())?->update(['is_active' => true]);
            }

            foreach (array_filter(SyncedKind::cases(), fn (SyncedKind $kind): bool => $kind->inSnapshot()) as $kind) {
                $pendingIds = $pending->where('resource', $kind->value)->pluck('record_id');
                $pendingUuids = $pending->where('resource', $kind->value)->pluck('client_uuid')->filter();
                $owner = $kind->owner();
                [$ownerKey, $ownerIds] = $owner !== null ? [$owner[1], $owner[0]->model()::query()->pluck('id')] : ['team_id', $teamIds];
                $records = collect($snapshot[$kind->value])->filter(fn (array $record): bool => ($kind->keepsDeleted() || empty($record['deleted_at'])) && $ownerIds->contains($record[$ownerKey]));
                $kind->stored()->whereNotIn('id', $records->pluck('id')->merge($pendingIds))->forceDelete();
                $records = $records->reject(fn (array $record): bool => $pendingIds->contains($record['id']) || $pendingUuids->contains($record['client_uuid'] ?? null));
                foreach ($records as $record) {
                    $this->saveRecord($kind, $record);
                }
            }

            foreach (array_filter(SyncedKind::cases(), fn (SyncedKind $kind): bool => $kind->owner() !== null) as $kind) {
                [$ownerKind, $ownerKey] = $kind->owner();
                $orphans = $kind->model()::query()->whereNotIn($ownerKey, $ownerKind->stored()->select('id'))->pluck('id');
                PendingWrite::query()->where('resource', $kind->value)->whereIn('record_id', $orphans)->delete();
                $kind->model()::query()->whereKey($orphans)->delete();
            }

            $this->saveRoutineOccurrences(
                collect($snapshot['routine_occurrences'])->filter(fn (array $occurrence): bool => $teamIds->contains($occurrence['routine']['team_id'])),
                $pending->where('resource', 'routine_occurrence_steps')->pluck('record_id'),
            );

            DB::table('sunny_sync_states')->updateOrInsert(['server' => self::server()], [
                'synced_at' => $snapshot['synced_at'],
                'fetched_at' => now(),
            ]);
        });
    }

    public function saveTeam(array $team): Team
    {
        return Team::query()->updateOrCreate(['id' => $team['id']], [
            'server' => self::server(),
            'name' => $team['name'],
            'slug' => $team['slug'] ?? null,
            'timezone' => $team['timezone'] ?? null,
            'is_personal' => (bool) ($team['is_personal'] ?? false),
            'week_start' => $team['week_start'] ?? null,
            'members' => self::members($team['members'] ?? []),
        ]);
    }

    public function forgetTeam(Team $team): void
    {
        DB::transaction(function () use ($team): void {
            PendingWrite::query()->where('team_id', $team->id)->delete();
            $team->delete();

            if (! Team::query()->where('server', self::server())->where('is_active', true)->exists()) {
                ($this->personalTeam() ?? Team::query()->where('server', self::server())->orderBy('name')->orderBy('id')->first())?->update(['is_active' => true]);
            }
        });
    }

    public function saveRecord(SyncedKind $kind, array $record): void
    {
        $fields = $kind->storedFields();
        $kind->stored()->updateOrCreate(['id' => $record['id']], ['server' => self::server(), ...array_fill_keys($fields, null), ...Arr::only($record, $fields)]);

        if ($kind === SyncedKind::Items && is_array($record['photos'] ?? null)) {
            $this->savePhotos($record['id'], $record['photos']);
        }
    }

    public function savePhotos(int $itemId, array $photos): void
    {
        $pending = PendingWrite::query()->forCurrentServer()->where('resource', SyncedKind::ItemPhotos)->get();
        $pendingIds = $pending->pluck('record_id');
        $pendingUuids = $pending->pluck('client_uuid')->filter();
        $photos = collect($photos)->filter(fn (mixed $photo): bool => is_array($photo) && is_int($photo['id'] ?? null));

        ItemPhoto::query()->where('item_id', $itemId)->whereNotIn('id', $photos->pluck('id')->merge($pendingIds))->where('id', '>', 0)->delete();

        $photos->reject(fn (array $photo): bool => $pendingIds->contains($photo['id']) || $pendingUuids->contains($photo['client_uuid'] ?? null))
            ->each(fn (array $photo) => $this->saveRecord(SyncedKind::ItemPhotos, [...$photo, 'item_id' => $itemId]));
    }

    /**
     * Clear local data for a new sign-in. Changes kept from an earlier session only survive when the same account signs back in.
     */
    public function startSession(?int $userId): void
    {
        $previous = DB::table('sunny_accounts')->where('server', self::server())->value('user_id');

        if ($userId === null || $previous === null || (int) $previous !== $userId) {
            PendingWrite::query()->forCurrentServer()->delete();
            ScanDraft::query()->forCurrentServer()->each(fn (ScanDraft $draft) => $draft->discard());
        }

        $this->clear();

        if ($userId !== null) {
            $this->rememberAccount($userId);
        }
    }

    public function rememberAccount(int $userId): void
    {
        DB::table('sunny_accounts')->updateOrInsert(['server' => self::server()], ['user_id' => $userId]);
    }

    public function rememberedAccount(): ?int
    {
        $userId = DB::table('sunny_accounts')->where('server', self::server())->value('user_id');

        return $userId === null ? null : (int) $userId;
    }

    /**
     * Forget downloaded data, keeping changes that haven't reached Sunny yet. The next download drops any for teams the signed-in account can't reach.
     */
    public function clear(): void
    {
        DB::transaction(function (): void {
            $pending = PendingWrite::query()->get();
            RoutineOccurrenceStep::query()->delete();
            RoutineOccurrence::query()->delete();
            DB::table('routine_days')->delete();
            Item::withTrashed()->whereNotIn('id', $pending->where('resource', SyncedKind::Items->value)->pluck('record_id')
                ->merge($pending->where('resource', SyncedKind::ItemPhotos->value)->pluck('payload.item_id')))->forceDelete();
            ItemPhoto::query()->whereNotIn('id', $pending->where('resource', SyncedKind::ItemPhotos->value)->pluck('record_id'))->delete();
            Recipe::query()->whereNotIn('id', $pending->where('resource', SyncedKind::Recipes->value)->pluck('record_id'))->delete();
            ChecklistItem::query()->whereNotIn('id', $pending->where('resource', SyncedKind::ChecklistItems->value)->pluck('record_id'))->delete();
            Checklist::query()->whereNotIn('id', $pending->where('resource', SyncedKind::Checklists->value)->pluck('record_id')
                ->merge($pending->where('resource', SyncedKind::ChecklistItems->value)->pluck('payload.checklist_id')))->delete();
            RoutineStep::query()->whereNotIn('id', $pending->where('resource', SyncedKind::RoutineSteps->value)->pluck('record_id'))->delete();
            Routine::query()->whereNotIn('id', $pending->where('resource', SyncedKind::Routines->value)->pluck('record_id')
                ->merge($pending->where('resource', SyncedKind::RoutineSteps->value)->pluck('payload.routine_id')))->delete();
            Team::query()->whereNotIn('id', $pending->pluck('team_id'))->delete();
            DB::table('calendar_snapshots')->delete();
            DB::table('sunny_sync_states')->delete();
        });
        DB::table('sunny_accounts')->update(['name' => null, 'email' => null, 'email_verified_at' => null]);
        Invitation::query()->delete();
        app(SunnyOutbox::class)->prunePhotos(includingNew: true);
        app(SunnyThumbnails::class)->prune(includingNew: true);
    }

    public function userId(): ?int
    {
        $userId = DB::table('sunny_accounts')->where('server', self::server())->value('user_id');

        return $userId === null ? null : (int) $userId;
    }

    /** @return array{name: string, email: string, verified: bool}|null */
    public function profile(): ?array
    {
        $account = DB::table('sunny_accounts')->where('server', self::server())->first();

        if (! is_string($account?->name) || ! is_string($account->email)) {
            return null;
        }

        return ['name' => $account->name, 'email' => $account->email, 'verified' => $account->email_verified_at !== null];
    }

    public function rememberProfile(mixed $user): void
    {
        if (! is_array($user) || ! is_string($user['name'] ?? null) || ! is_string($user['email'] ?? null)) {
            return;
        }

        DB::table('sunny_accounts')->where('server', self::server())->update([
            'name' => $user['name'],
            'email' => $user['email'],
            'email_verified_at' => is_string($user['email_verified_at'] ?? null) ? CarbonImmutable::parse($user['email_verified_at']) : null,
        ]);
    }

    public function needsEmailVerification(): bool
    {
        $profile = $this->profile();

        return $profile !== null && ! $profile['verified'];
    }

    public function requireEmailVerification(): void
    {
        DB::table('sunny_accounts')->where('server', self::server())->update(['email_verified_at' => null]);
    }

    /**
     * The fields the forms edit, which a queued save writes straight onto the local record.
     *
     * @return list<string>
     */
    public static function editableFields(string $type): array
    {
        return match ($type) {
            'recipes' => ['parent_id', 'name', 'source', 'servings', 'prep_time', 'cook_time', 'total_time', 'description', 'ingredients', 'instructions', 'notes', 'nutrition', 'tags'],
            'items' => ['parent_id', 'type', 'name', 'metadata'],
            'checklists' => ['type', 'name', 'user_id'],
            'item_photos' => ['item_id'],
            'checklist_items' => ['checklist_id', 'name', 'url'],
            'routines' => ['name', 'time_of_day', 'frequency', 'weekdays', 'day_of_month', 'starts_on', 'is_active', 'user_id'],
            'routine_steps' => ['routine_id', 'name'],
        };
    }

    /** @return list<string> */
    public static function storedFields(string $type): array
    {
        return match ($type) {
            'recipes' => ['team_id', ...self::editableFields($type), 'photo_url', 'thumb_url', 'share_url', 'created_at', 'updated_at'],
            'items' => ['team_id', ...self::editableFields($type), 'photo_url', 'thumb_url', 'created_at', 'updated_at', 'deleted_at'],
            'item_photos' => [...self::editableFields($type), 'url', 'thumb_url', 'position', 'created_at', 'updated_at'],
            'checklists' => ['team_id', ...self::editableFields($type), 'created_at', 'updated_at'],
            'checklist_items' => [...self::editableFields($type), 'position', 'completed_at', 'completed_by', 'created_at', 'updated_at'],
            'routines' => ['team_id', ...self::editableFields($type), 'created_at', 'updated_at'],
            'routine_steps' => [...self::editableFields($type), 'position', 'created_at', 'updated_at'],
        };
    }

    /** @return class-string<Recipe|Item|ItemPhoto|Checklist|ChecklistItem|Routine|RoutineStep> */
    public static function model(string $type): string
    {
        return match ($type) {
            'recipes' => Recipe::class,
            'items' => Item::class,
            'item_photos' => ItemPhoto::class,
            'checklists' => Checklist::class,
            'checklist_items' => ChecklistItem::class,
            'routines' => Routine::class,
            'routine_steps' => RoutineStep::class,
        };
    }

    /** @param class-string<Recipe|Item|ItemPhoto|Checklist|ChecklistItem|Routine|RoutineStep> $model */
    public static function type(string $model): string
    {
        return match ($model) {
            Recipe::class => 'recipes',
            Item::class => 'items',
            ItemPhoto::class => 'item_photos',
            Checklist::class => 'checklists',
            ChecklistItem::class => 'checklist_items',
            Routine::class => 'routines',
            RoutineStep::class => 'routine_steps',
        };
    }

    /** @return array{0: string, 1: string, 2: string}|null */
    public static function owner(string $type): ?array
    {
        return match ($type) {
            'item_photos' => ['items', 'item_id', 'photos'],
            'checklist_items' => ['checklists', 'checklist_id', 'items'],
            'routine_steps' => ['routines', 'routine_id', 'steps'],
            default => null,
        };
    }

    /** @return array{0: string, 1: string}|null */
    public static function children(string $type): ?array
    {
        return match ($type) {
            'items' => ['item_photos', 'item_id'],
            'checklists' => ['checklist_items', 'checklist_id'],
            'routines' => ['routine_steps', 'routine_id'],
            default => null,
        };
    }

    public static function stored(string $type): Builder
    {
        return self::model($type)::query()->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function inTeam(string $type, int $teamId): Builder
    {
        $query = self::model($type)::query()->where('server', self::server());
        $owner = self::owner($type);

        return $owner !== null
            ? $query->whereIn($owner[1], self::inTeam($owner[0], $teamId)->select('id'))
            : $query->where('team_id', $teamId);
    }

    public static function server(): string
    {
        return hash('sha256', rtrim((string) config('services.sunny.api_url'), '/'));
    }

    private function personalTeam(): ?Team
    {
        $userId = $this->userId();

        return Team::query()->where('server', self::server())->where('is_personal', true)->get()
            ->first(fn (Team $team): bool => $team->roleOf($userId) === TeamRole::Owner);
    }

    /** @return list<array{id: int, name: string, initials: string, role?: string}> */
    private static function members(array $members): array
    {
        return collect($members)
            ->filter(fn (mixed $member): bool => is_array($member) && is_int($member['id'] ?? null))
            ->map(fn (array $member): array => Arr::only($member, ['id', 'name', 'initials', 'role']))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array>  $occurrences
     */
    public function saveRoutineDay(int $teamId, string $date, Collection $occurrences): void
    {
        DB::transaction(function () use ($teamId, $date, $occurrences): void {
            $pending = PendingWrite::query()->forCurrentServer()->where('resource', 'routine_occurrence_steps')->get()->keyBy('record_id');
            $existing = RoutineOccurrence::query()->where('team_id', $teamId)->where('due_on', $date)->pluck('id');
            $localTicks = RoutineOccurrenceStep::query()->whereIn('routine_occurrence_id', $existing)->whereIn('id', $pending->keys())->pluck('completed_at', 'id');
            RoutineOccurrenceStep::query()->whereIn('routine_occurrence_id', $existing)->delete();
            RoutineOccurrence::query()->whereKey($existing)->delete();

            $pendingTicks = $pending->map(fn (PendingWrite $write, int $id): mixed => $write->payload['completed'] ? ($localTicks[$id] ?? now()) : null);

            $occurrences
                ->filter(fn (array $occurrence): bool => $occurrence['routine']['team_id'] === $teamId && $occurrence['due_on'] === $date)
                ->each(fn (array $occurrence) => $this->createRoutineOccurrence($occurrence, $pendingTicks));

            DB::table('routine_days')->updateOrInsert(['team_id' => $teamId, 'due_on' => $date], ['server' => self::server(), 'fetched_at' => now()]);
        });
    }

    public function hasRoutineDay(int $teamId, string $date): bool
    {
        return DB::table('routine_days')->where('server', self::server())->where('team_id', $teamId)->where('due_on', $date)->exists()
            || RoutineOccurrence::query()->forCurrentServer()->where('team_id', $teamId)->where('due_on', $date)->exists();
    }

    /**
     * @param  Collection<int, array>  $occurrences
     * @param  Collection<int, int>  $pendingStepIds
     */
    private function saveRoutineOccurrences(Collection $occurrences, Collection $pendingStepIds): void
    {
        $pendingTicks = RoutineOccurrenceStep::query()->whereIn('id', $pendingStepIds)->pluck('completed_at', 'id');
        $teams = Team::query()->where('server', self::server())->get();
        $replaced = RoutineOccurrence::query()
            ->where(fn (Builder $query) => $query->where('server', '!=', self::server())->orWhereNotIn('team_id', $teams->modelKeys()))
            ->pluck('id')
            ->merge($occurrences->pluck('id'));
        DB::table('routine_days')->where(fn ($query) => $query->where('server', '!=', self::server())->orWhereNotIn('team_id', $teams->modelKeys()))->delete();

        foreach ($teams as $team) {
            $today = $team->today();
            $dates = $occurrences->where('routine.team_id', $team->id)->pluck('due_on')->push($today->toDateString(), $today->addDay()->toDateString());
            [$oldest, $newest] = [$today->subDays(self::ROUTINE_DAYS_KEPT)->toDateString(), $today->addDays(self::ROUTINE_DAYS_KEPT + 1)->toDateString()];

            $replaced = $replaced->merge(RoutineOccurrence::query()->where('team_id', $team->id)->where(fn (Builder $query) => $query
                ->whereIn('due_on', $dates->unique())
                ->orWhereNotBetween('due_on', [$oldest, $newest]))->pluck('id'));
            DB::table('routine_days')->where('team_id', $team->id)->whereNotBetween('due_on', [$oldest, $newest])->delete();
        }

        RoutineOccurrenceStep::query()->whereIn('routine_occurrence_id', $replaced)->delete();
        RoutineOccurrence::query()->whereKey($replaced)->delete();

        foreach ($occurrences as $occurrence) {
            $this->createRoutineOccurrence($occurrence, $pendingTicks);
        }
    }

    /**
     * @param  Collection<int, mixed>  $pendingTicks
     */
    private function createRoutineOccurrence(array $occurrence, Collection $pendingTicks): void
    {
        RoutineOccurrence::query()->create([
            'id' => $occurrence['id'],
            'server' => self::server(),
            'team_id' => $occurrence['routine']['team_id'],
            'routine_id' => $occurrence['routine_id'],
            'due_on' => $occurrence['due_on'],
            'name' => $occurrence['routine']['name'],
            'time_of_day' => $occurrence['routine']['time_of_day'],
            'assignee' => $occurrence['routine']['user']['name'] ?? null,
        ]);

        foreach ($occurrence['steps'] as $step) {
            RoutineOccurrenceStep::query()->create([
                'id' => $step['id'],
                'server' => self::server(),
                'routine_occurrence_id' => $occurrence['id'],
                'name' => $step['name'],
                'position' => $step['position'] ?? null,
                'completed_at' => $pendingTicks->has($step['id']) ? $pendingTicks[$step['id']] : $step['completed_at'],
            ]);
        }
    }
}
