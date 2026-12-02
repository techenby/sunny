<?php

namespace App\Concerns;

use App\Actions\DestroySession;
use App\Http\Integrations\Sunny\EmailVerificationRequired;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Support\Offline;
use App\Support\ServerOutcome;
use App\Support\ServerResult;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use UnexpectedValueException;

trait CallsTheServer
{
    /**
     * @param  Closure(): mixed  $call
     * @param  (Closure(): bool)|null  $unsent
     */
    protected function callServer(Closure $call, ?Closure $unsent = null, bool $flush = true): ServerResult
    {
        if ($unsent !== null && $unsent()) {
            if (! $flush) {
                app(SunnySyncCoordinator::class)->dispatch();

                return new ServerResult(ServerOutcome::Unsent);
            }

            try {
                app(SunnySyncCoordinator::class)->sync();
            } catch (FatalRequestException) {
                return new ServerResult(ServerOutcome::Offline);
            } catch (AuthenticationException|RequestException|JsonException|ValidationException|RuntimeException) {
            }

            $this->refreshLocalSyncedData();

            if ($unsent()) {
                return new ServerResult(ServerOutcome::Unsent);
            }
        }

        if (Offline::now()) {
            return new ServerResult(ServerOutcome::Offline);
        }

        try {
            $value = $call();
        } catch (FatalRequestException) {
            return new ServerResult(ServerOutcome::Offline);
        } catch (EmailVerificationRequired) {
            $this->openEmailVerification();

            return new ServerResult(ServerOutcome::Redirected);
        } catch (RequestException $exception) {
            if ($exception->getResponse()->status() !== 401) {
                return new ServerResult(ServerOutcome::Refused, response: $exception->getResponse());
            }

            rescue(fn () => app(DestroySession::class)->handle(), report: false);
            $this->replaceStack('/');

            return new ServerResult(ServerOutcome::Redirected);
        } catch (AuthenticationException) {
            $this->replaceStack('/');

            return new ServerResult(ServerOutcome::Redirected);
        } catch (JsonException|UnexpectedValueException) {
            return new ServerResult(ServerOutcome::Unconfirmed);
        } catch (RuntimeException) {
            return new ServerResult(ServerOutcome::Locked);
        }

        return new ServerResult($value === null ? ServerOutcome::Unconfirmed : ServerOutcome::Ok, $value);
    }
}
