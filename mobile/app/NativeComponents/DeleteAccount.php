<?php

namespace App\NativeComponents;

use App\Concerns\CallsTheServer;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\SunnyAuth;
use App\Http\Integrations\Sunny\SunnyConnector;
use App\Support\Toast;
use Illuminate\View\View;
use Native\Mobile\Facades\Browser;

class DeleteAccount extends Component
{
    use CallsTheServer;

    public string $password = '';

    public string $error = '';

    /** @var array<string, string> */
    public array $blockingTeams = [];

    public function submit(): void
    {
        $this->error = '';
        $this->blockingTeams = [];

        if ($this->password === '') {
            $this->error = 'Enter your password to delete your account.';

            return;
        }

        $result = $this->callServer(fn () => app(SunnyAuth::class)->deleteAccount($this->password));
        $this->password = '';

        if ($result->is(ServerOutcome::Ok)) {
            $this->replaceStack('/');

            return;
        }

        $this->error = match ($result->outcome) {
            ServerOutcome::Redirected => '',
            ServerOutcome::Offline => 'Unable to connect to the server. Your account was not deleted.',
            default => $result->message('The server is unavailable right now. Your account was not deleted.', [
                403 => 'The server is unavailable right now. Your account was not deleted.',
                422 => $result->firstError() ?? 'The server couldn’t delete your account.',
                429 => 'Too many attempts. Please wait before trying again.',
            ]),
        };

        $this->blockingTeams = collect($result->status() === 422 ? $result->response->json('blocking_teams') ?? [] : [])
            ->filter(fn (mixed $team): bool => is_array($team) && is_string($team['slug'] ?? null) && is_string($team['name'] ?? null))
            ->mapWithKeys(fn (array $team): array => [$team['slug'] => $team['name']])
            ->all();
    }

    public function openTeamSettings(string $slug): void
    {
        if (! array_key_exists($slug, $this->blockingTeams)) {
            return;
        }

        if (! Browser::inApp(app(SunnyConnector::class)->siteUrl().'/settings/teams/'.rawurlencode($slug))) {
            Toast::error('Unable to open the website. Please try again.');
        }
    }

    public function render(): View
    {
        return view('native.delete-account');
    }
}
