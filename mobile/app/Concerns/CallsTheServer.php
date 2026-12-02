<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\ServerActions;
use App\Http\Integrations\Sunny\ServerResult;
use Closure;

trait CallsTheServer
{
    /**
     * @param  Closure(): mixed  $call
     * @param  (Closure(): bool)|null  $hasUnsent
     */
    protected function callServer(Closure $call, ?Closure $hasUnsent = null, bool $flush = true): ServerResult
    {
        $result = app(ServerActions::class)->run($call, $hasUnsent, $flush, $this->refreshLocalSyncedData(...));

        match ($result->redirectTo) {
            null => null,
            '/' => $this->replaceStack('/'),
            default => $this->replace($result->redirectTo),
        };

        return $result;
    }
}
