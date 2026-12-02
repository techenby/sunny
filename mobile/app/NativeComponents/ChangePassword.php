<?php

namespace App\NativeComponents;

use App\Concerns\CallsTheServer;
use App\Concerns\NeedsConnection;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;
use App\Http\Integrations\Sunny\SunnyAccount;
use App\Layouts\HidesTabBar;
use App\Support\Toast;
use Illuminate\View\View;

class ChangePassword extends Component implements HidesTabBar
{
    use CallsTheServer;
    use NeedsConnection;

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $offline = false;

    public string $error = '';

    /** @var array<string, string> */
    public array $fieldErrors = [];

    public bool $saving = false;

    public function save(): void
    {
        $this->offline = false;
        $this->error = '';
        $this->fieldErrors = array_filter([
            'current_password' => $this->currentPassword === '' ? 'Enter your current password.' : null,
            'password' => $this->password === '' ? 'Enter a new password.' : null,
            'password_confirmation' => $this->password !== '' && $this->passwordConfirmation !== $this->password ? 'The new passwords don’t match.' : null,
        ]);

        if ($this->fieldErrors !== []) {
            return;
        }

        $this->saving = true;
        $result = $this->callServer(fn () => app(SunnyAccount::class)->updatePassword($this->currentPassword, $this->password, $this->passwordConfirmation));
        $this->saving = false;

        if (! $result->is(ServerOutcome::Ok)) {
            $this->failed($result);

            return;
        }

        $this->currentPassword = '';
        $this->password = '';
        $this->passwordConfirmation = '';
        Toast::success('Password changed');
        $this->back();
    }

    public function render(): View
    {
        return view('native.change-password');
    }

    private function failed(ServerResult $result): void
    {
        if ($result->is(ServerOutcome::Offline)) {
            $this->offline = true;
        } elseif (! $result->is(ServerOutcome::Redirected)) {
            $fallback = 'The server couldn’t change your password right now.';
            $this->fieldErrors = $result->fieldErrors(['current_password', 'password', 'password_confirmation']);
            $this->error = $this->fieldErrors === [] ? $result->message($fallback, [403 => $fallback, 422 => $fallback]) : '';
        }
    }
}
