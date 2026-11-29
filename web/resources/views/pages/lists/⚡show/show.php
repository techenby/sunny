<?php

use App\Enums\ChecklistType;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Checklist $checklist;

    public string $newItem = '';

    public string $newItemUrl = '';

    public ?int $editingItemId = null;

    public string $editingName = '';

    public string $editingUrl = '';

    /** @return Collection<int, ChecklistItem> */
    #[Computed]
    public function items(): Collection
    {
        return $this->checklist->items()->with('completedBy')->get();
    }

    public function deleteDoneMessage(): string
    {
        $names = $this->items->filter(fn (ChecklistItem $item): bool => $item->isCompleted())->pluck('name');

        $named = $names->count() > 3
            ? $names->take(3)->implode(', ') . ' ' . __('and :count more', ['count' => $names->count() - 3])
            : $names->join(', ', ' ' . __('and') . ' ');

        return __(':items will be deleted from “:list” for everyone on your team.', ['items' => $named, 'list' => $this->checklist->name]);
    }

    public function addItem(): void
    {
        $this->authorize('update', $this->checklist);

        $this->newItem = trim($this->newItem);
        $this->newItemUrl = trim($this->newItemUrl);

        if ($this->newItem === '') {
            return;
        }

        $this->validate([
            'newItem' => ['string', 'max:255'],
            'newItemUrl' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        $this->checklist->items()->create([
            'name' => $this->newItem,
            'url' => $this->newItemUrl ?: null,
        ]);
        $this->reset('newItem', 'newItemUrl');

        unset($this->items);
    }

    public function editItem(int $itemId): void
    {
        $this->authorize('update', $this->checklist);

        $item = $this->item($itemId);

        $this->editingName = $item->name;
        $this->editingUrl = (string) $item->url;
        $this->editingItemId = $itemId;
        $this->resetValidation(['editingName', 'editingUrl']);
    }

    public function updateItem(): void
    {
        $this->authorize('update', $this->checklist);

        $item = $this->item((int) $this->editingItemId);

        $this->editingName = trim($this->editingName);
        $this->editingUrl = trim($this->editingUrl);

        $rules = ['editingName' => ['required', 'string', 'max:255']];

        if ($this->canEditLink($item)) {
            $rules['editingUrl'] = ['nullable', 'url:http,https', 'max:2048'];
        }

        $this->validate($rules, attributes: ['editingName' => __('item name'), 'editingUrl' => __('link')]);

        $item->update([
            'name' => $this->editingName,
            ...($this->canEditLink($item) ? ['url' => $this->editingUrl ?: null] : []),
        ]);
        $this->cancelEdit();

        unset($this->items);
    }

    public function cancelEdit(): void
    {
        $this->reset('editingItemId', 'editingName', 'editingUrl');
        $this->resetValidation(['editingName', 'editingUrl']);
    }

    public function clearCompleted(): void
    {
        $this->authorize('update', $this->checklist);

        $this->checklist->clearCompleted();

        unset($this->items);
    }

    public function removeItem(int $itemId): void
    {
        $this->authorize('update', $this->checklist);

        $this->item($itemId)->delete();

        unset($this->items);
    }

    public function resetList(): void
    {
        $this->authorize('update', $this->checklist);

        $this->checklist->reset();

        unset($this->items);
    }

    public function setItemCompleted(int $itemId, bool $completed): void
    {
        $this->authorize('update', $this->checklist);

        $this->item($itemId)->setCompleted($completed, Auth::user());

        unset($this->items);
    }

    public function canEditLink(ChecklistItem $item): bool
    {
        return $this->checklist->type === ChecklistType::Wishlist || filled($item->url);
    }

    private function item(int $itemId): ChecklistItem
    {
        return $this->checklist->items()->findOrFail($itemId);
    }
};
