<?php

namespace App\Http\Integrations\Sunny;

use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\RoutineStep;
use LogicException;

final class Changes
{
    public function __construct(private readonly SunnyOutbox $outbox) {}

    /** @param class-string $model */
    public function save(string $model, array $fields, ?int $id = null, ?int $teamId = null, ?string $photo = null): int
    {
        $kind = SyncedKind::fromModel($model);

        if ($id === null && $teamId === null) {
            throw new LogicException('A new record needs a team.');
        }

        return $this->outbox->queue($kind, $id === null ? $teamId : $this->outbox->teamOf($kind, $id), $fields, $id, $photo);
    }

    /** @param class-string $model */
    public function delete(string $model, int $id): void
    {
        $kind = SyncedKind::fromModel($model);

        $this->outbox->delete($kind, $this->outbox->teamOf($kind, $id), $id);
    }

    public function restore(int $itemId): Item
    {
        return $this->outbox->restore($this->currentTeam(), $itemId);
    }

    public function deleteForever(int $itemId): void
    {
        $this->outbox->forceDelete($this->currentTeam(), $itemId);
    }

    public function tickStep(int $stepId, bool $done): void
    {
        $this->outbox->queueRoutineStep($stepId, $done);
    }

    public function clearDone(int $listId): void
    {
        $this->outbox->clearCompleted($this->outbox->teamOf(SyncedKind::Checklists, $listId), $listId);
    }

    public function uncheckAll(int $listId): void
    {
        $this->outbox->resetChecklist($this->outbox->teamOf(SyncedKind::Checklists, $listId), $listId);
    }

    /** @param list<int> $itemIds */
    public function recheck(int $listId, array $itemIds): void
    {
        $teamId = $this->outbox->teamOf(SyncedKind::Checklists, $listId);
        $this->outbox->discard('checklist_resets', $listId);

        foreach ($itemIds as $id) {
            $this->outbox->queue(SyncedKind::ChecklistItems, $teamId, ['completed' => true], $id);
        }
    }

    /** @param list<int> $stepIds */
    public function reorderSteps(int $routineId, array $stepIds): void
    {
        $this->outbox->queue(SyncedKind::Routines, $this->outbox->teamOf(SyncedKind::Routines, $routineId), [SyncedKind::Routines->orderKey() => $stepIds], $routineId);

        foreach ($stepIds as $index => $id) {
            RoutineStep::query()->whereKey($id)->update(['position' => $index + 1]);
        }
    }

    /**
     * @param  list<int|string>  $photos
     * @param  list<int>  $removedIds
     */
    public function arrangePhotos(int $itemId, array $photos, array $removedIds): void
    {
        $teamId = $this->outbox->teamOf(SyncedKind::Items, $itemId);
        $existing = ItemPhoto::query()->where('item_id', $itemId)->orderBy('position')->orderBy('id')->pluck('id');

        foreach ($removedIds as $id) {
            if ($existing->contains($id)) {
                $this->outbox->delete(SyncedKind::ItemPhotos, $teamId, $id);
            }
        }

        $ids = [];
        $added = [];

        foreach ($photos as $photo) {
            $ids[] = is_int($photo) ? $photo : $added[] = $this->outbox->queue(SyncedKind::ItemPhotos, $teamId, ['item_id' => $itemId], null, $photo);
        }

        foreach ($ids as $position => $id) {
            ItemPhoto::query()->whereKey($id)->update(['position' => $position]);
        }

        if ($ids !== [...$existing->diff($removedIds)->values()->all(), ...$added]) {
            $this->outbox->queue(SyncedKind::Items, $teamId, [SyncedKind::Items->orderKey() => $ids], $itemId);
        }

        $cover = ItemPhoto::query()->find($ids[0] ?? null);

        Item::query()->whereKey($itemId)->update([
            'photo_url' => $cover?->url,
            'thumb_url' => $cover?->thumb_url,
            'thumb_path' => $cover?->thumb_path,
        ]);
    }

    /** @param class-string $model */
    public function discard(string $model, int $id): void
    {
        $this->outbox->discard(SyncedKind::fromModel($model), $id);
    }

    private function currentTeam(): int
    {
        return (int) app(SunnyTeam::class)->current()?->id;
    }
}
