<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\ServerActions;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use Closure;

trait CallsTheServer
{
    /**
     * @param  Closure(): mixed  $call
     * @param  (Closure(): bool)|null  $hasUnsent
     */
    protected function callServer(Closure $call, ?Closure $hasUnsent = null, bool $flush = true): ServerResult
    {
        $refresh = method_exists($this, 'refreshLocalSyncedData') ? $this->refreshLocalSyncedData(...) : null;
        $result = app(ServerActions::class)->run($call, $hasUnsent, $flush, $refresh);

        match ($result->redirectTo) {
            null => null,
            '/' => $this->replaceStack('/'),
            '/verify-email' => $this->openEmailVerification(),
        };

        return $result;
    }

    protected function syncIfTheServerDisagreed(ServerResult $result): void
    {
        if ($result->is(ServerOutcome::Refused) || $result->is(ServerOutcome::Unconfirmed)) {
            app(SunnySyncCoordinator::class)->dispatch();
        }
    }
}
