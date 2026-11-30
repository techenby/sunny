<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;

final class Costs
{
    /** @return array{cloud: array<string, mixed>|null, services: array<string, int>, totalCents: int, syncedAt: CarbonImmutable|null} */
    public static function summary(): array
    {
        $path = config('sunny.costs.path');
        $cloud = File::exists($path) ? File::json($path) : null;

        $services = array_filter(config('sunny.costs.services'), fn (?int $cents): bool => $cents !== null);

        return [
            'cloud' => $cloud,
            'services' => $services,
            'totalCents' => array_sum($cloud['items'] ?? []) + array_sum($services),
            'syncedAt' => isset($cloud['synced_at']) ? CarbonImmutable::parse($cloud['synced_at']) : null,
        ];
    }
}
