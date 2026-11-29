<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Lists;

use App\Mcp\Tools\Lists\Concerns\AcceptsChecklistItems;
use App\Mcp\Tools\Lists\Concerns\FormatsChecklists;
use App\Models\ChecklistItem;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Add one or more items to the end of a checklist on the current team, e.g. ["milk", "eggs"] on a shopping list. An item can also be an object with a name and a url, e.g. {"name": "Headphones", "url": "https://example.com/headphones"} on a wish list. New items start incomplete.')]
class AddChecklistItems extends Tool
{
    use AcceptsChecklistItems;
    use FormatsChecklists;

    public function handle(Request $request): Response|ResponseFactory
    {
        $this->normalizeChecklistItems($request);

        $validated = $request->validate([
            'checklist_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            ...$this->checklistItemRules(),
        ], [
            'items.required' => 'Provide at least one item name to add.',
            'items.min' => 'Provide at least one item name to add.',
            ...$this->checklistItemMessages(),
        ]);

        $checklist = $request->user()->currentTeam->checklists()->find($validated['checklist_id']);

        if ($checklist === null) {
            return Response::error('Checklist not found.');
        }

        Gate::forUser($request->user())->authorize('update', $checklist);

        $items = DB::transaction(fn (): array => array_map(
            fn (array $item): ChecklistItem => $checklist->items()->create($item),
            $validated['items'],
        ));

        return Response::structured([
            'checklist_id' => $checklist->id,
            'count' => count($items),
            'items' => array_map(fn (ChecklistItem $item): array => $this->formatChecklistItem($item), $items),
        ]);
    }

    /** @return array<string, JsonSchema> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'checklist_id' => $schema->integer()
                ->description('The id of the checklist to add items to. Use the list-checklists tool to find ids.')
                ->required(),
            'items' => $schema->array()
                ->items($this->checklistItemInputSchema($schema))
                ->min(1)
                ->description('The items to add, in order: each a name, or an object with a name and a url.')
                ->required(),
        ];
    }

    /** @return array<string, JsonSchema> */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'checklist_id' => $schema->integer()->required(),
            'count' => $schema->integer()->required(),
            'items' => $schema->array()->items($this->checklistItemOutputSchema($schema))->required()
                ->description('The newly created items.'),
        ];
    }
}
