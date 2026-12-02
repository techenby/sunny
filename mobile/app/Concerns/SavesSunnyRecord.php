<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\Changes;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Http\Integrations\Sunny\SunnyTeam;
use App\Models\Checklist;
use App\Models\Item;
use App\Models\Routine;
use Closure;
use Native\Mobile\Attributes\Computed;

trait SavesSunnyRecord
{
    public bool $saving = false;

    public ?int $savedId = null;

    public ?int $recordTeamId = null;

    #[Computed]
    public function teamId(): ?int
    {
        return $this->recordTeamId;
    }

    protected function initializeTeam(?int $id = null): void
    {
        $this->recordTeamId = $id ?? app(SunnyTeam::class)->current()?->id;
    }

    /** @param class-string $model */
    protected function saveRecord(string $model, array $fields, ?int $id = null, ?Closure $alongside = null, bool $openAfterSaving = false, ?string $photoPath = null): void
    {
        if ($this->saving || $this->savedId !== null) {
            return;
        }
        if ($this->teamId === null) {
            $this->error = SunnySyncCoordinator::NO_TEAM_ADVICE;

            return;
        }
        if ($this->teamId !== app(SunnyTeam::class)->current()?->id) {
            $this->error = 'The active team changed. Reopen this form from Summary before saving.';

            return;
        }
        $this->saving = true;
        $saved = app(LocalChanges::class)->make(function (Changes $changes) use ($model, $fields, $id, $alongside, $photoPath): int {
            $savedId = $changes->save($model, $fields, $id, $this->teamId, $photoPath);
            $alongside?->__invoke($changes, $savedId);

            return $savedId;
        });
        $this->saving = false;

        if (! $saved->ok) {
            $this->error = $saved->message ?? 'Unable to save on this phone. Try again.';

            return;
        }

        $this->savedId = $saved->value;

        if ($id !== null && ! $openAfterSaving) {
            $this->back();

            return;
        }

        $path = match ($model) {
            Item::class => 'inventory',
            Checklist::class => 'lists',
            Routine::class => 'routines',
            default => 'recipes',
        };
        $this->replace('/'.$path.'/'.$this->savedId);
    }
}
