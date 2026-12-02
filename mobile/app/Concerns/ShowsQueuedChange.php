<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\Changes;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Models\Checklist;
use App\Models\Item;
use App\Models\Routine;
use Native\Mobile\Attributes\Computed;
use Native\Mobile\Attributes\On;
use Native\Mobile\Events\Alert\ButtonPressed;
use Native\Mobile\Facades\Dialog;

trait ShowsQueuedChange
{
    /** @return array{error: string|null}|null */
    #[Computed]
    public function queuedChange(): ?array
    {
        $record = $this->queuedRecord();

        return $record === null ? null : app(LocalChanges::class)->queued(...$record);
    }

    public function confirmDiscardQueuedChange(): void
    {
        $record = $this->queuedRecord();

        if ($record === null || $this->queuedChange === null) {
            return;
        }

        [$model, $id] = $record;
        $noun = match ($model) {
            Item::class => 'thing',
            Checklist::class => 'list',
            Routine::class => 'routine',
            default => 'recipe',
        };

        Dialog::alert('Discard change?', $id < 0
            ? "This {$noun} never reached the server, so it will be deleted from this phone."
            : "Your edit will be replaced by the {$noun} on the server.", [
                ['label' => 'Cancel', 'style' => 'cancel'],
                ['label' => 'Discard', 'style' => 'destructive'],
            ])->id('discard-queued-change')->show();
    }

    #[On(ButtonPressed::class)]
    public function onAlertButtonPressed(string $label, ?string $id = null): void
    {
        if ($id === 'discard-queued-change' && $label === 'Discard') {
            $this->discardQueuedChange();
        }
    }

    public function discardQueuedChange(): void
    {
        $record = $this->queuedRecord();

        if ($record === null || $this->queuedChange === null) {
            return;
        }

        [$model, $id] = $record;

        if (! app(LocalChanges::class)->make(fn (Changes $changes) => $changes->discard($model, $id))->ok) {
            return;
        }

        if ($id < 0) {
            $this->back();

            return;
        }

        $this->refreshLocalSyncedData();
    }

    /** @return array{0: class-string, 1: int}|null */
    abstract protected function queuedRecord(): ?array;
}
