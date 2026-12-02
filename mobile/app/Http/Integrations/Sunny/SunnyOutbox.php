<?php

namespace App\Http\Integrations\Sunny;

use App\Models\ChecklistItem;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\PendingWrite;
use App\Models\RoutineOccurrence;
use App\Models\RoutineOccurrenceStep;
use App\Models\Team;
use App\Support\UnusedFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

class SunnyOutbox
{
    /**
     * Apply a save to the local record straight away and queue it for Sunny, folding it into any change still waiting for that record.
     *
     * @return int The local record's id, negative until Sunny confirms a new record.
     */
    public function queue(string $resource, int $teamId, array $payload, ?int $id = null, ?string $photoPath = null): int
    {
        $this->ensureRecordInTeam($resource, $teamId, $id);
        $model = SunnyStore::model($resource);
        if ($owner = SunnyStore::owner($resource)) {
            [$ownerType, $ownerKey] = $owner;
            $payload[$ownerKey] = $id === null ? ($payload[$ownerKey] ?? null) : $model::query()->whereKey($id)->value($ownerKey);
            if (! SunnyStore::inTeam($ownerType, $teamId)->whereKey($payload[$ownerKey])->exists()) {
                $noun = match ($ownerType) {
                    'checklists' => 'list',
                    'items' => 'thing',
                    default => 'routine',
                };
                $this->gone($ownerKey, "This {$noun} is no longer available.");
            }
        }
        if ($resource === 'items' && ($payload['parent_id'] ?? null) !== null) {
            if (! Item::forCurrentServer()->where('team_id', $teamId)->whereKey($payload['parent_id'])->exists()) {
                throw ValidationException::withMessages(['parent_id' => 'That place isn’t in this team.']);
            }
        }
        if ($photoPath !== null) {
            if (! is_file($photoPath) || ! is_readable($photoPath)) {
                throw ValidationException::withMessages(['photo' => 'Choose the photo again; its file is no longer available.']);
            }
            Validator::make(['photo' => new UploadedFile($photoPath, basename($photoPath), test: true)], [
                'photo' => ['image', 'max:10240'],
            ])->validate();
            $photoPath = $this->keepPhoto($photoPath);
        }

        return DB::transaction(function () use ($resource, $teamId, $payload, $id, $photoPath, $model): int {
            $record = $id === null ? $this->newRecord($resource, $teamId, $payload) : $model::query()->findOrFail($id);
            $record->fill([...Arr::only($payload, SunnyStore::editableFields($resource)), 'updated_at' => now()]);
            if ($resource === 'item_photos' && $photoPath !== null) {
                $record->url = $photoPath;
                $record->thumb_url = null;
                $record->thumb_path = null;
            } elseif ($photoPath !== null || ($payload['remove_photo'] ?? false)) {
                $record->photo_url = $photoPath;
                $record->thumb_url = null;
                $record->thumb_path = null;
            } elseif ($resource === 'recipes' && $id === null && ($payload['parent_id'] ?? null) !== null) {
                $record->fill(SunnyStore::inTeam('recipes', $teamId)->find($payload['parent_id'])?->only(['photo_url', 'thumb_url', 'thumb_path']) ?? []);
            }
            if (array_key_exists('completed', $payload)) {
                $record->completed_at = $payload['completed'] ? ($record->completed_at ?? now()) : null;
                $record->completed_by = $payload['completed'] ? $record->completed_by : null;
            }
            $record->save();

            if ($resource === 'routines' && $id !== null) {
                RoutineOccurrence::query()->where('routine_id', $id)->whereDate('due_on', '>=', today())->update(Arr::only($record->getAttributes(), ['name', 'time_of_day']));
            }

            $write = PendingWrite::query()->for($resource, $record->id)->first() ?? new PendingWrite([
                'server' => SunnyStore::server(), 'resource' => $resource, 'record_id' => $record->id, 'team_id' => $teamId,
                'client_uuid' => $id === null ? (string) Str::uuid() : null, 'payload' => [], 'version' => 0,
            ]);
            $removePhoto = $photoPath === null && (($write->payload['remove_photo'] ?? false) || ($payload['remove_photo'] ?? false));
            $write->fill([
                'payload' => [...$write->payload, ...$payload, ...(array_key_exists('remove_photo', $payload) ? ['remove_photo' => $removePhoto] : [])],
                'photo_path' => $photoPath ?? ($removePhoto ? null : $write->photo_path),
                'version' => $write->version + 1,
                'error' => null,
            ])->save();

            return $record->id;
        });
    }

    public function delete(string $resource, int $teamId, int $id): void
    {
        $this->ensureRecordInTeam($resource, $teamId, $id);

        DB::transaction(function () use ($resource, $teamId, $id): void {
            if ($id < 0) {
                $this->discard($resource, $id);

                return;
            }

            $record = SunnyStore::model($resource)::query()->findOrFail($id);
            $ownerKey = SunnyStore::owner($resource)[1] ?? null;
            $write = PendingWrite::query()->for($resource, $id)->first() ?? new PendingWrite([
                'server' => SunnyStore::server(), 'resource' => $resource, 'record_id' => $id, 'team_id' => $teamId, 'version' => 0,
            ]);
            $write->fill([
                'payload' => $ownerKey !== null ? [$ownerKey => $record->{$ownerKey}] : [],
                'client_uuid' => null,
                'photo_path' => null,
                'deletes' => true,
                'version' => $write->version + 1,
                'error' => null,
            ])->save();
            $record->delete();

            if (SunnyStore::children($resource) !== null) {
                $this->forgetChildren($resource, $id, keepSynced: $resource === 'items');
            }

            if ($resource === 'items') {
                Item::query()->forCurrentServer()->where('parent_id', $id)->update(['parent_id' => null]);
                $this->rewritePendingReference($resource, 'parent_id', $id, null);
            }

            if ($resource === 'routines') {
                $this->forgetRoutineOccurrences($id);
            }

            if ($resource === 'checklists') {
                PendingWrite::query()->forCurrentServer()->whereIn('resource', ['checklist_clears', 'checklist_resets'])->where('record_id', $id)->delete();
            }
        });
    }

    public function restore(?int $teamId, int $id): Item
    {
        $item = $this->deletedItem($teamId, $id);

        return DB::transaction(function () use ($item): Item {
            $teamId = $item->team_id;
            if ($item->parent_id !== null && ! Item::forCurrentServer()->where('team_id', $teamId)->whereKey($item->parent_id)->exists()) {
                $item->parent_id = null;
            }

            $item->updated_at = now();
            $item->restore();

            $write = PendingWrite::query()->for('items', $item->id)->first() ?? new PendingWrite([
                'server' => SunnyStore::server(), 'resource' => 'items', 'record_id' => $item->id, 'team_id' => $teamId, 'version' => 0,
            ]);
            $write->fill([
                'payload' => ['restore' => true],
                'client_uuid' => null,
                'photo_path' => null,
                'deletes' => false,
                'version' => $write->version + 1,
                'error' => null,
            ])->save();

            return $item;
        });
    }

    public function forceDelete(?int $teamId, int $id): void
    {
        $item = $this->deletedItem($teamId, $id);

        DB::transaction(function () use ($item): void {
            $write = PendingWrite::query()->for('items', $item->id)->first() ?? new PendingWrite([
                'server' => SunnyStore::server(), 'resource' => 'items', 'record_id' => $item->id, 'team_id' => $item->team_id, 'version' => 0,
            ]);
            $unsentDelete = $write->exists && $write->deletes;
            $write->fill([
                'payload' => ['forever' => true, ...($unsentDelete ? ['delete_first' => true] : [])],
                'client_uuid' => null,
                'photo_path' => null,
                'deletes' => true,
                'version' => $write->version + 1,
                'error' => null,
            ])->save();

            $this->forgetChildren('items', $item->id);
            Item::withTrashed()->forCurrentServer()->where('parent_id', $item->id)->update(['parent_id' => null]);
            $this->rewritePendingReference('items', 'parent_id', $item->id, null);
            $item->forceDelete();
        });

        $this->prunePhotos();
        app(SunnyThumbnails::class)->prune();
    }

    public function queueRoutineStep(int $id, bool $completed): void
    {
        DB::transaction(function () use ($id, $completed): void {
            $step = RoutineOccurrenceStep::forCurrentServer()->with('occurrence')->find($id);
            if ($step === null) {
                $this->gone('step', 'This step is no longer available.');
            }
            if ($completed && $step->occurrence->isDueLater()) {
                throw ValidationException::withMessages(['completed' => 'This step is for a later day. Tick it off on the day.']);
            }
            $step->update(['completed_at' => $completed ? now() : null]);

            $write = PendingWrite::query()->for('routine_occurrence_steps', $id)->first() ?? new PendingWrite([
                'server' => SunnyStore::server(), 'resource' => 'routine_occurrence_steps', 'record_id' => $id,
                'team_id' => $step->occurrence->team_id, 'payload' => [], 'version' => 0,
            ]);
            $write->fill([
                'payload' => ['routine_occurrence_id' => $step->routine_occurrence_id, 'completed' => $completed],
                'version' => $write->version + 1,
                'error' => null,
            ])->save();
        });
    }

    public function clearCompleted(int $teamId, int $checklistId): void
    {
        $this->ensureRecordInTeam('checklists', $teamId, $checklistId);

        DB::transaction(function () use ($teamId, $checklistId): void {
            $pending = PendingWrite::query()->forCurrentServer()->where('resource', 'checklist_items')->pluck('record_id');

            foreach (ChecklistItem::query()->where('checklist_id', $checklistId)->whereNotNull('completed_at')->get() as $item) {
                $pending->contains($item->id) ? $this->delete('checklist_items', $teamId, $item->id) : $item->delete();
            }

            $this->queueChecklistAction('checklist_clears', $teamId, $checklistId);
        });
    }

    public function resetChecklist(int $teamId, int $checklistId): void
    {
        $this->ensureRecordInTeam('checklists', $teamId, $checklistId);

        DB::transaction(function () use ($teamId, $checklistId): void {
            $ids = ChecklistItem::query()->where('checklist_id', $checklistId)->pluck('id');
            ChecklistItem::query()->whereKey($ids)->whereNotNull('completed_at')->update(['completed_at' => null, 'completed_by' => null, 'updated_at' => now()]);

            PendingWrite::query()->forCurrentServer()->where('resource', 'checklist_items')->whereIn('record_id', $ids)->get()
                ->filter(fn (PendingWrite $write): bool => ($write->payload['completed'] ?? false) === true)
                ->each(fn (PendingWrite $write) => $write->update(['payload' => [...$write->payload, 'completed' => false], 'version' => $write->version + 1]));

            $this->queueChecklistAction('checklist_resets', $teamId, $checklistId);
        });
    }

    /**
     * Throw away a record's queued change. A record Sunny has never seen goes with it: anything inside it moves to the top level, and a list's items are dropped.
     */
    public function discard(string $resource, int $id): void
    {
        DB::transaction(function () use ($resource, $id): void {
            PendingWrite::query()->for($resource, $id)->delete();

            if ($id >= 0) {
                return;
            }

            SunnyStore::stored($resource)->whereKey($id)->forceDelete();

            if (SunnyStore::children($resource) !== null) {
                $this->forgetChildren($resource, $id);
            }

            if (in_array($resource, ['recipes', 'items'], true)) {
                SunnyStore::stored($resource)->where('parent_id', $id)->update(['parent_id' => null]);
                $this->rewritePendingReference($resource, 'parent_id', $id, null);
            }
        });
    }

    /**
     * Point a new record, its children, and anything queued for them at the id Sunny assigned it.
     */
    public function adoptServerId(string $resource, int $localId, int $serverId): void
    {
        $model = SunnyStore::model($resource);
        SunnyStore::stored($resource)->whereKey($serverId)->forceDelete();
        $model::query()->whereKey($localId)->update(['id' => $serverId, 'local_id' => $localId]);
        PendingWrite::query()->for($resource, $localId)->update(['record_id' => $serverId]);

        if ($children = SunnyStore::children($resource)) {
            [$childType, $childKey] = $children;
            SunnyStore::model($childType)::query()->where($childKey, $localId)->update([$childKey => $serverId]);
            $this->rewritePendingReference($childType, $childKey, $localId, $serverId);
        }

        if (in_array($resource, ['recipes', 'items'], true)) {
            SunnyStore::stored($resource)->where('parent_id', $localId)->update(['parent_id' => $serverId]);
            $this->rewritePendingReference($resource, 'parent_id', $localId, $serverId);
        }

        [$ownerType, $orderKey] = match ($resource) {
            'item_photos' => ['items', 'photo_order'],
            'routine_steps' => ['routines', 'step_order'],
            default => [null, null],
        };

        if ($ownerType !== null) {
            PendingWrite::query()->forCurrentServer()->where('resource', $ownerType)->get()
                ->filter(fn (PendingWrite $write): bool => in_array($localId, $write->payload[$orderKey] ?? [], true))
                ->each(fn (PendingWrite $write) => $write->update(['payload' => [
                    ...$write->payload,
                    $orderKey => array_map(fn (int $id): int => $id === $localId ? $serverId : $id, $write->payload[$orderKey]),
                ]]));
        }
    }

    /**
     * @return array{error: string|null}|null Null when nothing is waiting to reach Sunny.
     */
    public function status(string $resource, int $id): ?array
    {
        $write = PendingWrite::query()->for($resource, $id)->first();

        return $write === null ? null : ['error' => $write->error];
    }

    public function teamOf(string $resource, int $id): int
    {
        $record = SunnyStore::model($resource)::query()->where('server', SunnyStore::server())->find($id)
            ?? $this->gone('record', 'This is no longer available.');
        $owner = SunnyStore::owner($resource);

        return $owner === null ? $record->team_id : $this->teamOf($owner[0], $record->{$owner[1]});
    }

    public function hasPending(): bool
    {
        return PendingWrite::query()->forCurrentServer()->whereNull('error')->exists();
    }

    /**
     * Delete kept photos that neither a queued change nor a local record still points at.
     */
    public function prunePhotos(bool $includingNew = false): void
    {
        $inUse = PendingWrite::query()->pluck('photo_path')
            ->merge(Item::withTrashed()->pluck('photo_url'))
            ->merge(SunnyStore::model('recipes')::query()->pluck('photo_url'))
            ->merge(ItemPhoto::query()->pluck('url'))
            ->filter()->flip();

        UnusedFiles::delete(self::photoDirectory(), $inUse, $includingNew);
    }

    public static function photoDirectory(): string
    {
        return storage_path('app/sunny-outbox');
    }

    /**
     * Copy the photo somewhere the system won't clear before it has been uploaded.
     */
    private function keepPhoto(string $path): string
    {
        File::ensureDirectoryExists(self::photoDirectory());
        $kept = self::photoDirectory().'/'.Str::uuid().'.'.(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg');
        File::copy($path, $kept);

        return $kept;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function nextLocalId(string $model): int
    {
        return min(0, (int) $model::query()->min('id'), (int) $model::query()->min('local_id')) - 1;
    }

    private function ensureRecordInTeam(string $resource, int $teamId, ?int $id): void
    {
        throw_unless(in_array($resource, ['recipes', 'items', 'item_photos', 'checklists', 'checklist_items', 'routines', 'routine_steps'], true), UnexpectedValueException::class);
        if (! Team::query()->where('server', SunnyStore::server())->whereKey($teamId)->exists()) {
            throw ValidationException::withMessages(['team' => SunnySyncCoordinator::REFRESH_ADVICE]);
        }
        if ($id !== null && ! SunnyStore::inTeam($resource, $teamId)->whereKey($id)->exists()) {
            $this->gone('record', 'This is no longer available.');
        }
    }

    private function deletedItem(?int $teamId, int $id): Item
    {
        if ($teamId !== null && ! Team::query()->where('server', SunnyStore::server())->whereKey($teamId)->exists()) {
            throw ValidationException::withMessages(['team' => SunnySyncCoordinator::REFRESH_ADVICE]);
        }

        return Item::onlyTrashed()->forCurrentServer()->when($teamId !== null, fn ($query) => $query->where('team_id', $teamId))->find($id)
            ?? $this->gone('record', 'This thing is no longer in Recently deleted.');
    }

    private function gone(string $key, string $message): never
    {
        app(SunnySyncCoordinator::class)->dispatch();

        throw ValidationException::withMessages([$key => $message]);
    }

    private function queueChecklistAction(string $resource, int $teamId, int $checklistId): void
    {
        PendingWrite::query()->for($resource, $checklistId)->delete();

        if ($checklistId > 0) {
            PendingWrite::query()->create([
                'server' => SunnyStore::server(), 'resource' => $resource, 'record_id' => $checklistId, 'team_id' => $teamId, 'payload' => [], 'version' => 1,
            ]);
        }
    }

    private function newRecord(string $resource, int $teamId, array $payload): Model
    {
        $model = SunnyStore::model($resource);
        $record = new $model(['id' => $this->nextLocalId($model), 'server' => SunnyStore::server(), 'created_at' => now()]);

        if ($owner = SunnyStore::owner($resource)) {
            $record->position = (int) $model::query()->where($owner[1], $payload[$owner[1]])->max('position') + 1;
        } else {
            $record->team_id = $teamId;
        }

        return $record;
    }

    private function forgetChildren(string $resource, int $id, bool $keepSynced = false): void
    {
        [$childType, $childKey] = SunnyStore::children($resource);
        $model = SunnyStore::model($childType);
        $ids = $model::query()->where($childKey, $id)->pluck('id');

        PendingWrite::query()->forCurrentServer()->where('resource', $childType)->get()
            ->filter(fn (PendingWrite $write): bool => $ids->contains($write->record_id) || ($write->payload[$childKey] ?? null) === $id)
            ->each->delete();
        $model::query()->whereKey($keepSynced ? $ids->filter(fn (int $childId): bool => $childId < 0) : $ids)->delete();
    }

    private function forgetRoutineOccurrences(int $routineId): void
    {
        $occurrenceIds = RoutineOccurrence::query()->where('routine_id', $routineId)->pluck('id');
        $stepIds = RoutineOccurrenceStep::query()->whereIn('routine_occurrence_id', $occurrenceIds)->pluck('id');

        PendingWrite::query()->forCurrentServer()->where('resource', 'routine_occurrence_steps')->whereIn('record_id', $stepIds)->delete();
        RoutineOccurrenceStep::query()->whereKey($stepIds)->delete();
        RoutineOccurrence::query()->whereKey($occurrenceIds)->delete();
    }

    private function rewritePendingReference(string $resource, string $key, int $from, ?int $to): void
    {
        PendingWrite::query()->forCurrentServer()->where('resource', $resource)->get()
            ->filter(fn (PendingWrite $write): bool => ($write->payload[$key] ?? null) === $from)
            ->each(fn (PendingWrite $write) => $write->update(['payload' => [...$write->payload, $key => $to]]));
    }
}
