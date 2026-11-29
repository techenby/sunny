<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Lists\Concerns;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;

trait AcceptsChecklistItems
{
    protected function normalizeChecklistItems(Request $request): void
    {
        $items = $request->get('items');

        if (is_array($items)) {
            $request->merge(['items' => array_map(fn (mixed $item): mixed => is_string($item) ? ['name' => $item] : $item, $items)]);
        }
    }

    /** @return array<string, array<int, string>> */
    protected function checklistItemRules(): array
    {
        return [
            'items.*' => ['required', 'array:name,url'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.url' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    protected function checklistItemMessages(): array
    {
        return [
            'items.*.required' => 'Each item must be a non-empty name.',
            'items.*.array' => 'Each item must be a name, or an object with a name and an optional url.',
            'items.*.name.required' => 'Each item must be a non-empty name.',
            'items.*.name.string' => 'Each item must be a name given as a string.',
            'items.*.name.max' => 'Each item name may not be longer than 255 characters.',
            'items.*.url.url' => 'Each item url must be an http or https link.',
            'items.*.url.max' => 'Each item url may not be longer than 2048 characters.',
        ];
    }

    protected function checklistItemInputSchema(JsonSchema $schema): Type
    {
        return $schema->anyOf([
            $schema->string()->max(255)->description('The item name.'),
            $schema->object([
                'name' => $schema->string()->max(255)->description('The item name.')->required(),
                'url' => $schema->string()->max(2048)->nullable()->description('An http or https link for the item, such as a product page.'),
            ]),
        ]);
    }
}
