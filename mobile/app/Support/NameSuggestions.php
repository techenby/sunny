<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Sunny\ItemScanner\Facades\ItemScanner;

class NameSuggestions
{
    private const TURNED_ON = 'name-suggestions-on';

    public function available(): bool
    {
        return ItemScanner::availability()['reason'] === null;
    }

    public function enabled(): bool
    {
        return Storage::exists(self::TURNED_ON) && $this->available();
    }

    public function turn(bool $on): void
    {
        $on ? Storage::put(self::TURNED_ON, now()->toIso8601String()) : Storage::delete(self::TURNED_ON);
    }
}
