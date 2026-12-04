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
    $keys = [...$kind->references(), $kind->ownerKey() ?? 'team_id'];

    expect(columnsOf($kind))->toContain(...$keys);
})->with(SyncedKind::cases());

it('has children that name it as their owner, and an owner that names it as its children', function (SyncedKind $kind) {
    expect($kind->ownerKey() === null)->toBe($kind->ownerKind() === null)
        ->and($kind->ownerRelation() === null)->toBe($kind->ownerKind() === null)
        ->and($kind->ownerKind()?->childKind())->toBe($kind->ownerKind() === null ? null : $kind)
        ->and($kind->ownerKind()?->childKey())->toBe($kind->ownerKey())
        ->and($kind->childKind()?->ownerKind())->toBe($kind->childKind() === null ? null : $kind)
        ->and($kind->childKind()?->ownerKey())->toBe($kind->childKey());
})->with(SyncedKind::cases());

it('is declared after the kind that owns it', function (SyncedKind $kind) {
    $ownerKind = $kind->ownerKind();

    expect($ownerKind === null || array_search($ownerKind, SyncedKind::cases(), true) < array_search($kind, SyncedKind::cases(), true))->toBeTrue();
})->with(SyncedKind::cases());

it('is found again from its model', function (SyncedKind $kind) {
    expect(SyncedKind::fromModel($kind->model()))->toBe($kind);
})->with(SyncedKind::cases());

it('orders only the kind it owns', function (SyncedKind $kind) {
    expect($kind->orderedKind())->toBe($kind->orderKey() === null ? null : $kind->childKind())
        ->and($kind->orderKey() === null || $kind->childKind() !== null)->toBeTrue();
})->with(SyncedKind::cases());

it('refers to other records only through the item, list, routine and parent keys', function () {
    expect(collect(SyncedKind::cases())->flatMap->references()->unique()->sort()->values()->all())
        ->toBe(['checklist_id', 'item_id', 'parent_id', 'routine_id']);
});
