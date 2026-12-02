<?php

namespace App\Http\Integrations\Sunny;

use App\Actions\DestroySession;
use App\Support\Offline;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use UnexpectedValueException;

class ServerActions
{
    public function __construct(
        private readonly SunnySyncCoordinator $sync,
        private readonly SunnyStore $store,
    ) {}

    /**
     * @param  Closure(): mixed  $call
     * @param  (Closure(): bool)|null  $hasUnsent
     * @param  (Closure(): void)|null  $refresh
     */
    public function run(Closure $call, ?Closure $hasUnsent = null, bool $flush = true, ?Closure $refresh = null): ServerResult
    {
        if ($hasUnsent !== null && $hasUnsent()) {
            if (! $flush) {
                $this->sync->dispatch();

                return new ServerResult(ServerOutcome::Unsent);
            }

            try {
                $this->sync->sync();
            } catch (FatalRequestException) {
                return new ServerResult(ServerOutcome::Offline);
            } catch (AuthenticationException|RequestException|JsonException|ValidationException|RuntimeException) {
            }

            $refresh?->__invoke();

            if ($hasUnsent()) {
                return new ServerResult(ServerOutcome::Unsent);
            }
        }

        if (Offline::now()) {
            return new ServerResult(ServerOutcome::Offline);
        }

        try {
            return new ServerResult(ServerOutcome::Ok, $call());
        } catch (FatalRequestException) {
            return new ServerResult(ServerOutcome::Offline);
        } catch (EmailVerificationRequired) {
            $this->store->requireEmailVerification();

            return new ServerResult(ServerOutcome::Redirected, redirectTo: '/verify-email');
        } catch (RequestException $exception) {
            return $exception->getResponse()->status() === 401
                ? $this->signedOut()
                : new ServerResult(ServerOutcome::Refused, response: $exception->getResponse());
        } catch (AuthenticationException) {
            return $this->signedOut();
        } catch (JsonException|UnexpectedValueException|ValidationException) {
            return new ServerResult(ServerOutcome::Unconfirmed);
        } catch (RuntimeException) {
            return new ServerResult(ServerOutcome::Locked);
        }
    }

    private function signedOut(): ServerResult
    {
        rescue(fn () => app(DestroySession::class)->handle(), report: false);

        return new ServerResult(ServerOutcome::Redirected, redirectTo: '/');
    }
}
