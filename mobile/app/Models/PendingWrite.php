<?php

namespace App\Models;

use App\Casts\StoredFilePath;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SyncedKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

use function Illuminate\Support\enum_value;

class PendingWrite extends Model
{
    protected $table = 'sunny_pending_writes';

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'array', 'photo_path' => StoredFilePath::class, 'deletes' => 'boolean'];
    }

    public function scopeForCurrentServer(Builder $query): void
    {
        $query->where('server', SunnyStore::server());
    }

    public function scopeFor(Builder $query, SyncedKind|string $resource, int $recordId): void
    {
        $query->forCurrentServer()->where('resource', enum_value($resource))->where('record_id', $recordId);
    }

    public function isFor(SyncedKind|string $resource): bool
    {
        return $this->resource === enum_value($resource);
    }

    /** @return Attribute<never, SyncedKind|string> */
    protected function resource(): Attribute
    {
        return Attribute::set(fn (SyncedKind|string $resource): string => enum_value($resource));
    }

    public function isCreate(): bool
    {
        return $this->record_id < 0;
    }
}
