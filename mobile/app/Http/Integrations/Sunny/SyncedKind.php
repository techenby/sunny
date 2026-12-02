<?php

namespace App\Http\Integrations\Sunny;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\Recipe;
use App\Models\Routine;
use App\Models\RoutineStep;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use ValueError;

enum SyncedKind: string
{
    case Recipes = 'recipes';
    case Items = 'items';
    case ItemPhotos = 'item_photos';
    case Checklists = 'checklists';
    case ChecklistItems = 'checklist_items';
    case Routines = 'routines';
    case RoutineSteps = 'routine_steps';

    /** @return class-string<Recipe|Item|ItemPhoto|Checklist|ChecklistItem|Routine|RoutineStep> */
    public function model(): string
    {
        return match ($this) {
            self::Recipes => Recipe::class,
            self::Items => Item::class,
            self::ItemPhotos => ItemPhoto::class,
            self::Checklists => Checklist::class,
            self::ChecklistItems => ChecklistItem::class,
            self::Routines => Routine::class,
            self::RoutineSteps => RoutineStep::class,
        };
    }

    /** @param class-string $class */
    public static function fromModel(string $class): self
    {
        return array_find(self::cases(), fn (self $kind): bool => $kind->model() === $class)
            ?? throw new ValueError("{$class} is not a synced kind.");
    }

    public function ownerKind(): ?self
    {
        return match ($this) {
            self::ItemPhotos => self::Items,
            self::ChecklistItems => self::Checklists,
            self::RoutineSteps => self::Routines,
            default => null,
        };
    }

    public function ownerKey(): ?string
    {
        return match ($this) {
            self::ItemPhotos => 'item_id',
            self::ChecklistItems => 'checklist_id',
            self::RoutineSteps => 'routine_id',
            default => null,
        };
    }

    public function ownerRelation(): ?string
    {
        return match ($this) {
            self::ItemPhotos => 'photos',
            self::ChecklistItems => 'items',
            self::RoutineSteps => 'steps',
            default => null,
        };
    }

    public function childKind(): ?self
    {
        return array_find(self::cases(), fn (self $kind): bool => $kind->ownerKind() === $this);
    }

    public function childKey(): ?string
    {
        return $this->childKind()?->ownerKey();
    }

    /** @return list<string> */
    public function editableFields(): array
    {
        return match ($this) {
            self::Recipes => ['parent_id', 'name', 'source', 'servings', 'prep_time', 'cook_time', 'total_time', 'description', 'ingredients', 'instructions', 'notes', 'nutrition', 'tags'],
            self::Items => ['parent_id', 'type', 'name', 'metadata'],
            self::Checklists => ['type', 'name', 'user_id'],
            self::ItemPhotos => ['item_id'],
            self::ChecklistItems => ['checklist_id', 'name', 'url'],
            self::Routines => ['name', 'time_of_day', 'frequency', 'weekdays', 'day_of_month', 'starts_on', 'is_active', 'user_id'],
            self::RoutineSteps => ['routine_id', 'name'],
        };
    }

    /** @return list<string> */
    public function storedFields(): array
    {
        return match ($this) {
            self::Recipes => ['team_id', ...$this->editableFields(), 'photo_url', 'thumb_url', 'share_url', 'created_at', 'updated_at'],
            self::Items => ['team_id', ...$this->editableFields(), 'photo_url', 'thumb_url', 'created_at', 'updated_at', 'deleted_at'],
            self::ItemPhotos => [...$this->editableFields(), 'url', 'thumb_url', 'position', 'created_at', 'updated_at'],
            self::Checklists => ['team_id', ...$this->editableFields(), 'created_at', 'updated_at'],
            self::ChecklistItems => [...$this->editableFields(), 'position', 'completed_at', 'completed_by', 'created_at', 'updated_at'],
            self::Routines => ['team_id', ...$this->editableFields(), 'created_at', 'updated_at'],
            self::RoutineSteps => [...$this->editableFields(), 'position', 'created_at', 'updated_at'],
        };
    }

    public function orderKey(): ?string
    {
        return match ($this) {
            self::Items => 'photo_order',
            self::Routines => 'step_order',
            default => null,
        };
    }

    public function orderedKind(): ?self
    {
        return $this->orderKey() !== null ? $this->childKind() : null;
    }

    /** @return list<string> */
    public function references(): array
    {
        return [
            ...($this->ownerKey() !== null ? [$this->ownerKey()] : []),
            ...(in_array($this, [self::Recipes, self::Items], true) ? ['parent_id'] : []),
        ];
    }

    public function inSnapshot(): bool
    {
        return $this !== self::ItemPhotos;
    }

    public function keepsDeleted(): bool
    {
        return $this === self::Items;
    }

    public function stored(): Builder
    {
        return $this->model()::query()->withoutGlobalScope(SoftDeletingScope::class);
    }

    public function inTeam(int $teamId): Builder
    {
        $query = $this->model()::query()->where('server', SunnyStore::server());

        return $this->ownerKind() !== null
            ? $query->whereIn($this->ownerKey(), $this->ownerKind()->inTeam($teamId)->select('id'))
            : $query->where('team_id', $teamId);
    }
}
