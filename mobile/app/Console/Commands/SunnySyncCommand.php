<?php

namespace App\Console\Commands;

use App\Http\Integrations\Sunny\EmailVerificationRequired;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;
use ZXN\NativeWatch\Core\Laravel\NativeWatch;

#[Signature('sunny:sync')]
#[Description('Synchronize Sunny data opportunistically in the background')]
class SunnySyncCommand extends Command
{
    public function handle(SunnySyncCoordinator $coordinator): int
    {
        if ($coordinator->isDue()) {
            $this->sync($coordinator);
        }

        NativeWatch::flush();

        return self::SUCCESS;
    }

    private function sync(SunnySyncCoordinator $coordinator): void
    {
        try {
            $coordinator->sync();
        } catch (AuthenticationException|UnauthorizedException) {
            $this->warn('Sunny authentication is unavailable.');
        } catch (EmailVerificationRequired) {
            $this->warn('Sunny needs this account to verify its email.');
        } catch (RequestException|FatalRequestException|RuntimeException $exception) {
            report($exception);
        }
    }
}
