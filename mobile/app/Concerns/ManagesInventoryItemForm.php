<?php

namespace App\Concerns;

use App\Enums\ItemType;
use App\Http\Integrations\Sunny\Changes;
use App\Models\Item;
use Native\Mobile\Attributes\Computed;

/**
 * The inventory item form's state and rules, shared by the create and edit
 * screens.
 *
 * Mirrors App\Livewire\Forms\Inventory\ItemForm in the sunnyhome.app web app.
 */
trait ManagesInventoryItemForm
{
    use ChoosesInventoryParent;
    use ManagesItemPhotos;
    use SavesSunnyRecord;

    public string $name = '';

    /** Index into {@see ItemType::cases()}. */
    public int $typeIndex = 0;

    /**
     * Metadata as the editable key/value pairs the form renders.
     *
     * @var list<array{key: string, value: string}>
     */
    public array $metadata = [];

    public string $error = '';

    /**
     * Load an existing item into the form.
     *
     * @param  array{id: int, parent_id: int|null, type: ItemType, name: string, metadata: array<string, string>|null, created_at: string, updated_at: string}  $item
     */
    public function fillFromItem(array $item): void
    {
        $this->initializeTeam($item['team_id']);
        $this->loadPhotos($item['id']);
        $this->name = $item['name'];
        $this->typeIndex = (int) array_search($item['type'], ItemType::cases(), strict: true);
        $this->parentId = $this->parentChoice($item['parent_id']) === null ? null : $item['parent_id'];
        $this->metadata = collect($item['metadata'] ?? [])
            ->map(fn (string $value, string $key): array => ['key' => $key, 'value' => $value])
            ->values()
            ->all();
    }

    /**
     * @return list<ItemType>
     */
    #[Computed]
    public function typeChoices(): array
    {
        return [ItemType::Item, ItemType::Bin, ItemType::Location];
    }

    #[Computed]
    public function type(): ItemType
    {
        return ItemType::cases()[$this->typeIndex] ?? ItemType::Item;
    }

    public function chooseType(string $type): void
    {
        $this->typeIndex = (int) array_search(ItemType::from($type), ItemType::cases(), strict: true);
    }

    public function addMetadata(): void
    {
        $this->metadata[] = ['key' => '', 'value' => ''];
    }

    public function removeMetadata(int $index): void
    {
        unset($this->metadata[$index]);

        $this->metadata = array_values($this->metadata);
    }

    public function setMetadataKey(int $index, string $key): void
    {
        if (isset($this->metadata[$index])) {
            $this->metadata[$index]['key'] = $key;
        }
    }

    public function setMetadataValue(int $index, string $value): void
    {
        if (isset($this->metadata[$index])) {
            $this->metadata[$index]['value'] = $value;
        }
    }

    /**
     * The metadata pairs collapsed into the shape the Item model stores,
     * dropping the blank rows the form leaves behind.
     *
     * @return array<string, string>|null
     */
    #[Computed]
    public function metadataMap(): ?array
    {
        return collect($this->metadata)
            ->filter(fn (array $pair): bool => trim($pair['key']) !== '')
            ->mapWithKeys(fn (array $pair): array => [trim($pair['key']) => $pair['value']])
            ->all() ?: null;
    }

    protected function itemPayload(): array
    {
        return [
            'name' => trim($this->name), 'type' => $this->type->value,
            'parent_id' => $this->parentId, 'metadata' => $this->metadataMap,
        ];
    }

    protected function saveItem(?int $id = null): void
    {
        $this->saveRecord(Item::class, $this->itemPayload(), $id, fn (Changes $changes, int $itemId) => $this->arrangePhotos($changes, $itemId));
    }

    protected function validationError(): string
    {
        if (trim($this->name) === '') {
            return 'Give it a name.';
        }

        if (mb_strlen(trim($this->name)) > 255) {
            return 'The name is too long (255 characters max).';
        }
        if ($this->parentId !== null && $this->selectedParent === null) {
            return 'That place isn’t in this team.';
        }

        $keys = collect($this->metadata)
            ->map(fn (array $pair): string => trim($pair['key']))
            ->filter();

        if ($keys->duplicates()->isNotEmpty()) {
            return 'Each detail needs a different name.';
        }

        $missingValue = collect($this->metadata)
            ->contains(fn (array $pair): bool => trim($pair['key']) !== '' && trim($pair['value']) === '');

        if ($missingValue) {
            return 'Fill in every detail, or remove the empty ones.';
        }

        $missingName = collect($this->metadata)
            ->contains(fn (array $pair): bool => trim($pair['key']) === '' && trim($pair['value']) !== '');

        if ($missingName) {
            return 'Give every detail a name, or remove the empty ones.';
        }

        if ($keys->count() > 50) {
            return 'An item can have at most 50 details.';
        }

        $tooLong = collect($this->metadata)
            ->contains(fn (array $pair): bool => mb_strlen(trim($pair['key'])) > 255 || mb_strlen(trim($pair['value'])) > 255);

        if ($tooLong) {
            return 'Each detail name and value can be at most 255 characters.';
        }

        return '';
    }
}
