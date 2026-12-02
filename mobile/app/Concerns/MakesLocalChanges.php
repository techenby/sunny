<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\Changes;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Outcome;
use App\Support\Toast;
use Closure;

trait MakesLocalChanges
{
    protected const string SAVE_FAILURE = 'Unable to save on this phone. Try again.';

    /**
     * @template T
     *
     * @param  Closure(Changes): T  $change
     * @return Outcome<T>
     */
    protected function change(Closure $change, string $failure = self::SAVE_FAILURE, bool $toast = false): Outcome
    {
        $outcome = app(LocalChanges::class)->make($change);
        $problem = $outcome->ok ? '' : $outcome->message ?? $failure;

        if (! $toast) {
            $this->error = $problem;
        } elseif ($problem !== '') {
            Toast::error($problem);
        }

        if ($outcome->ok && method_exists($this, 'refreshLocalSyncedData')) {
            $this->refreshLocalSyncedData();
        }

        return $outcome;
    }
}
