<?php

namespace Tests\Fixtures;

use App\Concerns\CallsTheServer;
use App\Http\Integrations\Sunny\Requests\GetUserRequest;
use App\Http\Integrations\Sunny\SunnyAuth;
use App\NativeComponents\Component;
use Illuminate\View\View;

class ServerActionScreen extends Component
{
    use CallsTheServer;

    public function run(): void
    {
        $this->callServer(fn () => app(SunnyAuth::class)->authenticatedConnector()->send(new GetUserRequest)->json('data'));
    }

    public function render(): View
    {
        return view('server-action-screen');
    }
}
