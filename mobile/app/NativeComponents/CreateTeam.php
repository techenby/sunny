<?php

namespace App\NativeComponents;

use App\Concerns\CallsTheServer;
use App\Concerns\NeedsConnection;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\SunnyTeams;
use App\Layouts\HidesTabBar;
use App\Support\Toast;
use Illuminate\View\View;

class CreateTeam extends Component implements HidesTabBar
{
    use CallsTheServer;
    use NeedsConnection;

    public string $name = '';

    public string $nameError = '';

    public string $error = '';

    public bool $offline = false;

    public bool $creating = false;

    public function create(): void
    {
        $name = trim($this->name);
        $this->nameError = '';
        $this->error = '';
        $this->offline = false;

        if ($name === '') {
            $this->nameError = 'Enter a name for the team.';

            return;
        }

        $this->creating = true;

        $result = $this->callServer(fn () => app(SunnyTeams::class)->create($name));
        $this->creating = false;

        if ($result->is(ServerOutcome::Ok)) {
            Toast::success('Created '.$name);
            $this->replace('/preferences/team');
        } elseif ($result->is(ServerOutcome::Offline)) {
            $this->offline = true;
        } elseif (($message = $result->firstError('name')) !== null) {
            $this->nameError = $message;
        } elseif (! $result->is(ServerOutcome::Redirected)) {
            $this->error = $result->teamMessage('The server couldn’t create the team right now.');
        }
    }

    public function render(): View
    {
        return view('native.create-team');
    }
}
