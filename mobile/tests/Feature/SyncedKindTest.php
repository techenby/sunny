<?php

use App\Http\Integrations\Sunny\SyncedKind;
use Illuminate\Support\Facades\Schema;

function columnsOf(SyncedKind $kind): array
{
    return Schema::getColumnListing((new ($kind->model()))->getTable());
}

it('stores only columns its table has', function (SyncedKind $kind) {
    expect(columnsOf($kind))->toContain('id', 'server', ...$kind->storedFields())
        ->and($kind->storedFields())->toContain(...$kind->editableFields());
})->with(SyncedKind::cases());

it('points at other records through columns its table has', function (SyncedKind $kind) {
    $keys = [...$kind->references(), ...($kind->owner() !== null ? [$kind->owner()[1]] : ['team_id'])];

    expect(columnsOf($kind))->toContain(...$keys);
})->with(SyncedKind::cases());

it('has children that name it as their owner, and an owner that names it as its children', function (SyncedKind $kind) {
    [$ownerKind, $ownerKey] = $kind->owner() ?? [null, null];
    [$childKind, $childKey] = $kind->children() ?? [null, null];

    expect($ownerKind?->children())->toBe($ownerKind === null ? null : [$kind, $ownerKey])
        ->and($childKind === null ? null : array_slice($childKind->owner(), 0, 2))->toBe($childKind === null ? null : [$kind, $childKey]);
})->with(SyncedKind::cases());

it('is declared after the kind that owns it', function (SyncedKind $kind) {
    $ownerKind = $kind->owner()[0] ?? null;

    expect($ownerKind === null || array_search($ownerKind, SyncedKind::cases(), true) < array_search($kind, SyncedKind::cases(), true))->toBeTrue();
})->with(SyncedKind::cases());

it('is found again from its model', function (SyncedKind $kind) {
    expect(SyncedKind::fromModel($kind->model()))->toBe($kind);
})->with(SyncedKind::cases());

it('orders a child kind it owns', function (SyncedKind $kind) {
    expect($kind->orderKey() === null || $kind->children() !== null)->toBeTrue();
})->with(SyncedKind::cases());

it('refers to other records only through the item, list, routine and parent keys', function () {
    expect(collect(SyncedKind::cases())->flatMap->references()->unique()->sort()->values()->all())
        ->toBe(['checklist_id', 'item_id', 'parent_id', 'routine_id']);
});
