<?php

use App\Http\Integrations\Sunny\Changes;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Requests\ChecklistActionRequest;
use App\Http\Integrations\Sunny\Requests\DeleteRecordRequest;
use App\Http\Integrations\Sunny\Requests\SaveRecordRequest;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Http\Integrations\Sunny\SunnyWrites;
use App\Http\Integrations\Sunny\SyncedKind;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\Recipe;
use App\Models\Routine;
use App\Models\RoutineOccurrenceStep;
use App\Models\RoutineStep;
use App\Models\Team;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Native\Mobile\AsyncTask;
use Native\Mobile\Testing\FakeAsyncTask;
use Native\Mobile\Testing\Native;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

beforeEach(function (): void {
    Native::fakeBridge()->respondTo('SecureStorage.Get', ['value' => 'saved-token']);
    seedSunnyData();
    $this->async = AsyncTask::fake();
    $this->changes = app(LocalChanges::class);
});

function localChangeSyncs(FakeAsyncTask $async): int
{
    return collect($async->dispatched)->where('shared', 'sunny-sync-complete')->count();
}

function echoSavedRecords(array &$sent): void
{
    Saloon::fake([
        SaveRecordRequest::class => function (PendingRequest $pending) use (&$sent): MockResponse {
            $sent[] = [$pending->getMethod()->value, $pending->getRequest()->resolveEndpoint(), $pending->body()?->all()];
            $id = (int) basename($pending->getRequest()->resolveEndpoint());

            return MockResponse::make(['data' => ['id' => $id]]);
        },
        DeleteRecordRequest::class => function (PendingRequest $pending) use (&$sent): MockResponse {
            $sent[] = ['DELETE', $pending->getRequest()->resolveEndpoint(), null];

            return MockResponse::make([], 204);
        },
        ChecklistActionRequest::class => function (PendingRequest $pending) use (&$sent): MockResponse {
            $sent[] = ['POST', $pending->getRequest()->resolveEndpoint(), null];

            return MockResponse::make(['data' => ['id' => 1, 'items' => []]]);
        },
    ]);
}

it('keeps a change on the phone, returns what it made and starts one sync', function (): void {
    $outcome = $this->changes->make(fn (Changes $changes): int => $changes->save(Item::class, ['name' => 'Spice rack', 'type' => 'bin', 'parent_id' => 1], teamId: 1));

    expect($outcome->ok)->toBeTrue()
        ->and($outcome->message)->toBeNull()
        ->and($outcome->value)->toBe(-1)
        ->and(Item::find(-1)->only('name', 'parent_id', 'team_id'))->toBe(['name' => 'Spice rack', 'parent_id' => 1, 'team_id' => 1])
        ->and($this->changes->queued(Item::class, -1))->toBe(['error' => null])
        ->and(localChangeSyncs($this->async))->toBe(1);
});

it('reads the team from the record, so the queued change reaches the right place on the server', function (): void {
    $sent = [];
    echoSavedRecords($sent);

    $this->changes->make(function (Changes $changes): void {
        $changes->save(ChecklistItem::class, ['name' => 'Oat milk'], 1);
        $changes->delete(ChecklistItem::class, 3);
    });

    expect(ChecklistItem::find(1)->name)->toBe('Oat milk')->and(ChecklistItem::find(3))->toBeNull();

    app(SunnyWrites::class)->push();

    expect($sent)->toBe([
        ['PATCH', '/teams/family/checklists/1/items/1', ['name' => 'Oat milk']],
        ['DELETE', '/teams/family/checklists/1/items/3', null],
    ]);
});

it('returns the first validation message, keeps nothing and does not sync', function (): void {
    $outcome = $this->changes->make(fn (Changes $changes): int => $changes->save(Item::class, ['parent_id' => 99], 3));

    expect($outcome->ok)->toBeFalse()
        ->and($outcome->message)->toBe('That place isn’t in this team.')
        ->and(Item::find(3)->parent_id)->toBe(2)
        ->and($this->changes->queued(Item::class, 3))->toBeNull()
        ->and(localChangeSyncs($this->async))->toBe(0);
});

it('says a record that has gone is no longer available', function (): void {
    $outcome = $this->changes->make(fn (Changes $changes) => $changes->delete(Recipe::class, 99));

    expect($outcome->ok)->toBeFalse()->and($outcome->message)->toBe('This is no longer available.');
});

it('reports an unexpected error without a message for the screen to word', function (): void {
    Exceptions::fake();

    $outcome = $this->changes->make(function (Changes $changes): void {
        $changes->save(Item::class, ['name' => 'Moved'], 3);

        throw new RuntimeException('Disk full');
    });

    expect($outcome->ok)->toBeFalse()->and($outcome->message)->toBeNull()
        ->and(Item::find(3)->name)->toBe('Canned tomatoes')
        ->and($this->changes->hasUnsent(Item::class, 3))->toBeFalse()
        ->and(localChangeSyncs($this->async))->toBe(0);
    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'Disk full');
});

it('keeps all of a change or none of it', function (): void {
    $outcome = $this->changes->make(function (Changes $changes): void {
        $changes->save(Item::class, ['parent_id' => 6], 3);
        $changes->save(Item::class, ['parent_id' => 99], 4);
    });

    expect($outcome->ok)->toBeFalse()
        ->and(Item::find(3)->parent_id)->toBe(2)
        ->and($this->changes->hasUnsent(Item::class, 3, 4))->toBeFalse();
});

it('needs a team to make a new record', function (): void {
    Exceptions::fake();

    $outcome = $this->changes->make(fn (Changes $changes): int => $changes->save(Recipe::class, ['name' => 'Soup']));

    expect($outcome->ok)->toBeFalse()->and($outcome->message)->toBeNull()->and(Recipe::where('name', 'Soup')->exists())->toBeFalse();
    Exceptions::assertReported(LogicException::class);
});

it('tells which changes the server refused', function (): void {
    Saloon::fake([SaveRecordRequest::class => MockResponse::make(['errors' => ['name' => ['That name is taken.']]], 422)]);

    $this->changes->make(function (Changes $changes): void {
        $changes->save(ChecklistItem::class, ['name' => 'Eggs'], 1);
    });
    app(SunnyWrites::class)->push();

    expect($this->changes->queued(ChecklistItem::class, 1))->toBe(['error' => 'That name is taken.'])
        ->and($this->changes->refused(ChecklistItem::class, [1, 2, 3]))->toBe([1 => 'That name is taken.'])
        ->and($this->changes->queued(ChecklistItem::class, 2))->toBeNull();
});

it('knows whether a record, or anything under it, has a change waiting', function (): void {
    expect($this->changes->hasUnsent(Item::class, 2))->toBeFalse();

    $this->changes->make(fn (Changes $changes) => $changes->save(RoutineStep::class, ['name' => 'Floss'], 22));
    $this->changes->make(fn (Changes $changes) => $changes->save(Item::class, ['name' => 'Rice'], 5));

    expect($this->changes->hasUnsent(Item::class, 2))->toBeFalse()
        ->and($this->changes->hasUnsent(Item::class, 2, 5))->toBeTrue()
        ->and($this->changes->hasUnsent(Routine::class, 2))->toBeTrue()
        ->and($this->changes->hasUnsent(Routine::class, 1))->toBeFalse()
        ->and($this->changes->hasUnsent(Recipe::class, -4))->toBeTrue();
});

it('counts a photo waiting to be added as a change to its thing', function (): void {
    $photo = tempnam(sys_get_temp_dir(), 'photo').'.jpg';
    imagejpeg(imagecreatetruecolor(4, 4), $photo);

    $this->changes->make(fn (Changes $changes) => $changes->arrangePhotos(8, [$photo], []));

    expect($this->changes->hasUnsent(Item::class, 8))->toBeTrue()
        ->and($this->changes->queued(Item::class, 8))->toBeNull()
        ->and(Item::find(8)->photo_url)->toBe(ItemPhoto::where('item_id', 8)->sole()->url);
});

it('puts photos in order, makes the first the cover and sends the order', function (): void {
    foreach ([501, 502, 503] as $position => $id) {
        app(SunnyStore::class)->saveRecord(SyncedKind::ItemPhotos, [
            'id' => $id, 'item_id' => 3, 'position' => $position, 'url' => "https://sunny.example/photos/{$id}.jpg", 'thumb_url' => null,
            'created_at' => '2026-11-16T10:00:00Z', 'updated_at' => '2026-11-16T10:00:00Z',
        ]);
    }
    $sent = [];
    echoSavedRecords($sent);

    $this->changes->make(fn (Changes $changes) => $changes->arrangePhotos(3, [503, 501], [502]));

    expect(ItemPhoto::where('item_id', 3)->orderBy('position')->pluck('id')->all())->toBe([503, 501])
        ->and(Item::find(3)->photo_url)->toBe('https://sunny.example/photos/503.jpg');

    app(SunnyWrites::class)->push();

    expect($sent)->toContain(['DELETE', '/teams/family/items/3/photos/502', null])
        ->toContain(['PATCH', '/teams/family/items/3', ['photo_order' => [503, 501]]]);
});

it('reorders a routine’s steps on the phone and sends the order', function (): void {
    $sent = [];
    echoSavedRecords($sent);

    $this->changes->make(fn (Changes $changes) => $changes->reorderSteps(1, [13, 11, 12]));

    expect(RoutineStep::where('routine_id', 1)->orderBy('position')->pluck('id')->all())->toBe([13, 11, 12]);

    app(SunnyWrites::class)->push();

    expect($sent)->toBe([['PATCH', '/teams/family/routines/1', ['step_order' => [13, 11, 12]]]]);
});

it('clears a list’s done items, sending the clear once', function (): void {
    $sent = [];
    echoSavedRecords($sent);

    $this->changes->make(fn (Changes $changes) => $changes->clearDone(1));

    expect(ChecklistItem::where('checklist_id', 1)->pluck('name')->all())->toBe(['Milk', 'Bread']);

    app(SunnyWrites::class)->push();

    expect($sent)->toBe([['POST', '/teams/family/checklists/1/clear-completed', null]]);
});

it('unchecks a list, and takes the uncheck back by ticking the items again before the server hears of it', function (): void {
    Saloon::fake([ChecklistActionRequest::class => unreachableSunny()]);

    $this->changes->make(fn (Changes $changes) => $changes->uncheckAll(1));

    expect(ChecklistItem::find(2)->completed_at)->toBeNull()->and($this->changes->hasUnsent(Checklist::class, 1))->toBeTrue();

    $sent = [];
    echoSavedRecords($sent);
    $this->changes->make(fn (Changes $changes) => $changes->recheck(1, [2]));
    app(SunnyWrites::class)->push();

    expect(ChecklistItem::find(2)->completed_at)->not->toBeNull()
        ->and($sent)->toBe([['PATCH', '/teams/family/checklists/1/items/2', ['completed' => true]]]);
});

it('ticks the items again when an uncheck is taken back on a list the server hasn’t created yet', function (): void {
    $list = $this->changes->make(fn (Changes $changes): int => $changes->save(Checklist::class, ['name' => 'Packing', 'type' => 'todo'], teamId: 1))->value;
    $socks = $this->changes->make(fn (Changes $changes): int => $changes->save(ChecklistItem::class, ['checklist_id' => $list, 'name' => 'Socks'], teamId: 1))->value;
    $this->changes->make(fn (Changes $changes): int => $changes->save(ChecklistItem::class, ['completed' => true], $socks));
    $this->changes->make(fn (Changes $changes) => $changes->uncheckAll($list));

    $recheck = $this->changes->make(fn (Changes $changes) => $changes->recheck($list, [$socks]));

    expect($list)->toBeLessThan(0)
        ->and($recheck->ok)->toBeTrue()
        ->and(ChecklistItem::find($socks)->completed_at)->not->toBeNull();
});

it('restores a deleted thing and deletes it forever', function (): void {
    $this->changes->make(fn (Changes $changes) => $changes->delete(Item::class, 10));

    $restored = $this->changes->make(fn (Changes $changes): Item => $changes->restore(10));

    expect($restored->value->name)->toBe('Camping tent')->and(Item::find(10))->not->toBeNull();

    $this->changes->make(fn (Changes $changes) => $changes->delete(Item::class, 10));
    $this->changes->make(fn (Changes $changes) => $changes->deleteForever(10));

    expect(Item::withTrashed()->find(10))->toBeNull()
        ->and($this->changes->make(fn (Changes $changes): Item => $changes->restore(10))->message)->toBe('This thing is no longer in Recently deleted.');
});

it('ticks a routine step', function (): void {
    expect($this->changes->make(fn (Changes $changes) => $changes->tickStep(12, true))->ok)->toBeTrue()
        ->and(RoutineOccurrenceStep::find(12)->completed_at)->not->toBeNull()
        ->and($this->changes->make(fn (Changes $changes) => $changes->tickStep(99, true))->message)->toBe('This step is no longer available.');
});

it('discards a queued change, putting back what the server has', function (): void {
    $this->changes->make(fn (Changes $changes) => $changes->save(Recipe::class, ['name' => 'Pancakes'], 1));
    $this->changes->make(fn (Changes $changes) => $changes->discard(Recipe::class, 1));

    expect($this->changes->queued(Recipe::class, 1))->toBeNull();
});

it('sends a new list made on the phone with the method the server expects', function (): void {
    $sent = [];
    Saloon::fake([SaveRecordRequest::class => function (PendingRequest $pending) use (&$sent): MockResponse {
        $sent[] = [$pending->getMethod(), $pending->getRequest()->resolveEndpoint()];

        return MockResponse::make(['data' => ['id' => 100, 'team_id' => 1, 'name' => 'Hardware', 'type' => 'todo', 'user_id' => null, 'items' => []]], 201);
    }]);

    $this->changes->make(fn (Changes $changes): int => $changes->save(Checklist::class, ['name' => 'Hardware', 'type' => 'todo'], teamId: 1));
    app(SunnyWrites::class)->push();

    expect($sent)->toBe([[Method::POST, '/teams/family/checklists']])->and(Checklist::find(100)->name)->toBe('Hardware');
});

it('keeps what worked when a change made inside another fails, and syncs once at the end', function (): void {
    $outcomes = $this->changes->make(fn (): array => [
        $this->changes->make(fn (Changes $changes): int => $changes->save(Item::class, ['name' => 'Hammer'], 8)),
        $this->changes->make(fn (Changes $changes): int => $changes->save(Item::class, ['parent_id' => 99], 9)),
    ]);

    expect($outcomes->ok)->toBeTrue()
        ->and(array_column($outcomes->value, 'ok'))->toBe([true, false])
        ->and(Item::find(8)->name)->toBe('Hammer')
        ->and(Item::find(9)->parent_id)->toBe(7)
        ->and(localChangeSyncs($this->async))->toBe(1);
});

it('keeps a change and reports it when the sync can’t be started', function (): void {
    Exceptions::fake();
    Cache::shouldReceive('add')->andThrow(new RuntimeException('Cache is unavailable'));

    $outcome = $this->changes->make(fn (Changes $changes): int => $changes->save(Item::class, ['name' => 'Hammer'], 8));

    expect($outcome->ok)->toBeTrue()
        ->and(Item::find(8)->name)->toBe('Hammer')
        ->and($this->changes->queued(Item::class, 8))->toBe(['error' => null]);
    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'Cache is unavailable');
});

it('restores or deletes forever only what the current team deleted', function (string $verb): void {
    Team::query()->create(['id' => 2, 'server' => SunnyStore::server(), 'name' => 'Work', 'slug' => 'work']);
    Item::find(10)->update(['team_id' => 2]);
    Item::find(10)->delete();

    $outcome = $this->changes->make(fn (Changes $changes) => $changes->{$verb}(10));

    expect($outcome->message)->toBe('This thing is no longer in Recently deleted.')
        ->and(Item::onlyTrashed()->find(10))->not->toBeNull();
})->with(['restore', 'deleteForever']);

it('asks for a refresh when restoring or deleting forever without a team on the phone', function (string $verb): void {
    $this->changes->make(fn (Changes $changes) => $changes->delete(Item::class, 10));
    Team::query()->delete();

    expect($this->changes->make(fn (Changes $changes) => $changes->{$verb}(10))->message)->toBe(SunnySyncCoordinator::REFRESH_ADVICE);
})->with(['restore', 'deleteForever']);
