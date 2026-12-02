<?php

namespace Tests\Fixtures;

use App\Concerns\CallsTheServer;
use App\Http\Integrations\Sunny\Requests\GetUserRequest;
use App\Http\Integrations\Sunny\SunnyAuth;
use App\NativeComponents\Component;
use Illuminate\View\View;
use UnexpectedValueException;

class ServerActionScreen extends Component
{
    use CallsTheServer;

    /** @var list<bool>|null */
    public ?array $unsent = null;

    public bool $flush = true;

    public int $refreshed = 0;

    public ?string $outcome = null;

    public mixed $value = null;

    public string $message = '';

    public function run(): void
    {
        $result = $this->callServer(
            fn () => app(SunnyAuth::class)->authenticatedConnector()->send(new GetUserRequest)->json('data') ?? throw new UnexpectedValueException,
            unsent: $this->unsent === null ? null : fn (): bool => (bool) array_shift($this->unsent),
            flush: $this->flush,
        );

        $this->outcome = $result->outcome->name;
        $this->value = $result->value;
        $this->message = $result->message('The server couldn’t do it.', [404 => 'It’s gone.'], unconfirmed: 'The server didn’t confirm it.');
    }

    protected function refreshLocalSyncedData(): void
    {
        $this->refreshed++;
    }

    public function render(): View
    {
        return view('server-action-screen');
    }
}
