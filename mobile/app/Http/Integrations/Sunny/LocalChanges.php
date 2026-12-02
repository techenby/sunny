<?php

namespace App\Http\Integrations\Sunny;

use App\Models\PendingWrite;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class LocalChanges
{
    private static int $depth = 0;

    public function __construct(private readonly SunnyOutbox $outbox) {}

    /**
     * @template T
     *
     * @param  Closure(Changes): T  $change
     * @return Outcome<T>
     */
    public function make(Closure $change): Outcome
    {
        self::$depth++;

        try {
            $value = DB::transaction(fn () => $change(new Changes($this->outbox)));
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            return $message === null ? Outcome::failed() : Outcome::invalid($message);
        } catch (Throwable $exception) {
            report($exception);

            return Outcome::failed();
        } finally {
            self::$depth--;
        }

        if (self::$depth === 0) {
            rescue(fn () => app(SunnySyncCoordinator::class)->dispatch());
        }

        return Outcome::ok($value);
    }

    /**
     * @param  class-string  $model
     * @return array{error: string|null}|null
     */
    public function queued(string $model, int $id): ?array
    {
        return $this->outbox->status(SyncedKind::fromModel($model), $id);
    }

    /**
     * @param  class-string  $model
     * @param  iterable<int>  $ids
     * @return array<int, string>
     */
    public function refused(string $model, iterable $ids): array
    {
        return PendingWrite::query()->forCurrentServer()->where('resource', SyncedKind::fromModel($model))
            ->whereIn('record_id', collect($ids))->whereNotNull('error')->pluck('error', 'record_id')->all();
    }

    /** @param class-string $model */
    public function hasUnsent(string $model, int ...$ids): bool
    {
        $kind = SyncedKind::fromModel($model);
        $childKind = $kind->childKind();
        $childKey = $kind->childKey();

        return collect($ids)->contains(fn (int $id): bool => $id < 0)
            || PendingWrite::query()->forCurrentServer()->whereIn('resource', $kind === SyncedKind::Checklists ? [$kind->value, 'checklist_clears', 'checklist_resets'] : [$kind->value])->whereIn('record_id', $ids)->exists()
            || ($childKind !== null && PendingWrite::query()->forCurrentServer()->where('resource', $childKind)->get()
                ->contains(fn (PendingWrite $write): bool => in_array($write->payload[$childKey] ?? null, $ids, true)));
    }
}
