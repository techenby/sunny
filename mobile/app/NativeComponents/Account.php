<?php

namespace App\NativeComponents;

use App\Concerns\CallsTheServer;
use App\Concerns\NeedsConnection;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;
use App\Http\Integrations\Sunny\SunnyAccount;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnyTokenStore;
use App\Layouts\HidesTabBar;
use App\Support\Offline;
use App\Support\Toast;
use Illuminate\View\View;
use Native\Mobile\AsyncTask;
use RuntimeException;

class Account extends Component implements HidesTabBar
{
    use CallsTheServer;
    use NeedsConnection;

    public string $name = '';

    public string $email = '';

    public string $savedEmail = '';

    public bool $verified = true;

    public bool $emailChanged = false;

    public bool $verificationSent = false;

    public ?string $offline = null;

    public string $error = '';

    /** @var array<string, string> */
    public array $fieldErrors = [];

    public bool $saving = false;

    public function mount(): void
    {
        $this->useProfile(app(SunnyStore::class)->profile());
        $this->refreshProfile();
    }

    public function save(): void
    {
        $this->resetProblems();
        $this->name = trim($this->name);
        $this->email = trim($this->email);

        if ($this->name === '') {
            $this->fieldErrors['name'] = 'Enter your name.';
        }

        if (filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            $this->fieldErrors['email'] = 'Enter a valid email address.';
        }

        if ($this->fieldErrors !== []) {
            return;
        }

        $previousEmail = app(SunnyStore::class)->profile()['email'] ?? null;
        $this->saving = true;
        $result = $this->callServer(fn () => app(SunnyAccount::class)->update($this->name, $this->email));
        $this->saving = false;

        if (! $result->is(ServerOutcome::Ok)) {
            $this->failed($result, 'save', 'The server couldn’t save your changes right now.');

            return;
        }

        $this->useProfile($result->value);

        if ($previousEmail !== null && $previousEmail !== $this->email) {
            $this->emailChanged = true;
            $this->verificationSent = true;
        }

        Toast::success($this->emailChanged && ! $this->verified ? 'Saved. We sent a link to verify '.$this->email.'.' : 'Saved');
    }

    public function sendVerification(): void
    {
        $this->resetProblems();

        $result = $this->callServer(fn () => app(SunnyAccount::class)->sendVerificationEmail());

        if (! $result->is(ServerOutcome::Ok)) {
            $this->failed($result, 'verification', 'The server couldn’t send the email right now.');

            return;
        }

        if ($result->value) {
            $this->verificationSent = true;
            Toast::success('Verification email sent to '.$this->savedEmail);

            return;
        }

        $this->verified = true;
        Toast::info('Your email is already verified.');
    }

    public function offlineReassurance(): ?string
    {
        return $this->offline === 'verification' && ! $this->disconnected ? 'Nothing’s been sent yet.' : null;
    }

    public function render(): View
    {
        return view('native.account');
    }

    private function refreshProfile(): void
    {
        if (Offline::now()) {
            return;
        }

        try {
            $token = app(SunnyTokenStore::class)->get();
        } catch (RuntimeException) {
            return;
        }

        if ($token === null) {
            return;
        }

        $saved = app(SunnyStore::class)->profile();

        AsyncTask::dispatch(static fn (): ?array => app(SunnyAccount::class)->refresh($token))
            ->finished(function (?array $profile) use ($saved): void {
                if ($profile === null) {
                    return;
                }

                if ($saved === null || ($this->name === $saved['name'] && $this->email === $saved['email'])) {
                    $this->useProfile($profile);
                } else {
                    $this->savedEmail = $profile['email'];
                    $this->verified = $profile['verified'];
                }
            })
            ->failed(fn () => null);
    }

    /** @param  array{name: string, email: string, verified: bool}|null  $profile */
    private function useProfile(?array $profile): void
    {
        if ($profile === null) {
            return;
        }

        $this->name = $profile['name'];
        $this->email = $profile['email'];
        $this->savedEmail = $profile['email'];
        $this->verified = $profile['verified'];
    }

    private function resetProblems(): void
    {
        $this->offline = null;
        $this->error = '';
        $this->fieldErrors = [];
    }

    private function failed(ServerResult $result, string $offline, string $fallback): void
    {
        if ($result->is(ServerOutcome::Offline)) {
            $this->offline = $offline;
        } elseif (! $result->is(ServerOutcome::Redirected)) {
            $this->fieldErrors = $result->fieldErrors(['name', 'email']);
            $this->error = $this->fieldErrors === [] ? $result->message($fallback, [403 => $fallback, 422 => $fallback]) : '';
        }
    }
}
