<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\Changes;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\Outcome;
use Closure;

trait MakesLocalChanges
{
    /**
     * @template T
     *
     * @param  Closure(Changes): T  $change
     * @return Outcome<T>
     */
    protected function change(Closure $change, string $failure = 'Unable to save on this phone. Try again.'): Outcome
    {
        $outcome = app(LocalChanges::class)->make($change);
        $this->error = $outcome->ok ? '' : $outcome->message ?? $failure;

        if ($outcome->ok) {
            $this->refreshLocalSyncedData();
        }

        return $outcome;
    }
}
