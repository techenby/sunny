<?php

namespace App\NativeComponents;

use App\Actions\OpenSharedRecipe;
use App\Actions\SaveSharedRecipe;
use App\Casts\RecipeLines;
use App\Concerns\CallsTheServer;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Http\Integrations\Sunny\SunnyTeam;
use App\Http\Integrations\Sunny\SunnyTokenStore;
use App\Support\Offline;
use App\Support\ProblemNote;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Native\Mobile\AsyncTask;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Facades\Browser;
use RuntimeException;

#[Lazy]
class SharedRecipe extends Component
{
    use CallsTheServer;

    public string $state = 'loading';

    public string $message = '';

    /** @var array<string, mixed>|null */
    public ?array $recipe = null;

    /** @var array{kind: string, title: string, message: string}|null */
    public ?array $saveNote = null;

    public ?string $saveUuid = null;

    public ?int $savedId = null;

    public bool $alreadySaved = false;

    public function mount(): void
    {
        if (app(SunnyStore::class)->lastSyncedAt() === null) {
            $this->replaceStack('/');

            return;
        }

        $this->load();
    }

    public function load(): void
    {
        $this->state = 'loading';
        $this->message = '';

        if (Offline::now()) {
            $this->loaded(['status' => 'offline']);

            return;
        }

        try {
            $token = app(SunnyTokenStore::class)->get();
        } catch (RuntimeException) {
            $this->loaded(['status' => 'error', 'message' => 'Unlock your phone, then try again.']);

            return;
        }

        if ($token === null) {
            $this->loaded(['status' => 'error', 'message' => 'Sign in to open shared recipes.']);

            return;
        }

        $shareToken = (string) $this->param('token');

        AsyncTask::dispatch(static fn (): array => app(OpenSharedRecipe::class)->handle($shareToken, $token))
            ->finished(fn (array $result) => $this->loaded($result))
            ->failed(fn () => $this->loaded(app(OpenSharedRecipe::class)->handle($shareToken, $token)));
    }

    public function teamName(): ?string
    {
        $team = app(SunnyTeam::class)->current();

        return $team === null ? null : (app(SunnyTeam::class)->choices()[$team->id] ?? $team->name);
    }

    /**
     * @return array<string, string>
     */
    public function details(): array
    {
        return collect([
            'Servings' => $this->recipe['servings'] ?? null,
            'Prep time' => $this->recipe['prep_time'] ?? null,
            'Cook time' => $this->recipe['cook_time'] ?? null,
            'Total time' => $this->recipe['total_time'] ?? null,
        ])->filter(fn (mixed $value): bool => is_string($value) && $value !== '')->all();
    }

    /**
     * @return list<array{type: string, text: string, number?: int|null}>
     */
    public function lines(string $field): array
    {
        $value = $this->recipe[$field] ?? null;
        $rows = is_string($value) ? RecipeLines::fromText($value) : (is_array($value) ? $value : []);
        $number = 0;

        return collect($rows)
            ->filter(fn (mixed $row): bool => is_array($row) && is_string($row['text'] ?? null))
            ->map(function (array $row) use (&$number): array {
                $heading = ($row['type'] ?? null) === 'heading';

                return ['type' => $heading ? 'heading' : 'item', 'text' => $row['text'], 'number' => $heading ? null : ++$number];
            })
            ->values()
            ->all();
    }

    public function openSource(): void
    {
        if (Recipes::isSourceUrl($this->recipe['source'] ?? null)) {
            Browser::inApp($this->recipe['source']);
        }
    }

    public function save(): void
    {
        if ($this->recipe === null || $this->savedId !== null) {
            return;
        }

        $this->saveNote = null;
        $team = app(SunnyTeam::class)->current();

        if ($team === null) {
            $this->saveNote = self::saveFailure(SunnySyncCoordinator::REFRESH_ADVICE);

            return;
        }

        $this->saveUuid ??= (string) Str::uuid();
        $result = $this->callServer(fn () => app(SaveSharedRecipe::class)->handle((string) $this->param('token'), $team, $this->saveUuid));

        if ($result->is(ServerOutcome::Ok)) {
            $this->savedId = $result->value['id'];
            $this->alreadySaved = ! $result->value['created'];

            return;
        }

        if ($result->status() === 404) {
            $this->state = 'gone';
            $this->recipe = null;

            return;
        }

        $this->saveNote = match ($result->outcome) {
            ServerOutcome::Redirected => null,
            ServerOutcome::Offline => ProblemNote::offline(),
            default => self::saveFailure($result->message('The server couldn’t save it right now.', [
                403 => 'You can’t add recipes to '.$this->teamName().'.',
                422 => $this->teamName().' isn’t one of your teams anymore.',
                429 => 'Too many attempts. Please wait before trying again.',
            ], unconfirmed: 'The server didn’t confirm the save.')),
        };
    }

    public function openSaved(): void
    {
        if ($this->savedId !== null) {
            $this->navigate('/recipes/'.$this->savedId);
        }
    }

    public function goToRecipes(): void
    {
        $this->navigate('/recipes');
    }

    /**
     * @param  array{status: string, recipe?: array<string, mixed>, message?: string}  $result
     */
    protected function loaded(array $result): void
    {
        $this->state = $result['status'];
        $this->message = $result['message'] ?? '';
        $this->recipe = $result['status'] === 'found' ? ($result['recipe'] ?? null) : null;
    }

    /**
     * @return array{kind: string, title: string, message: string}
     */
    private static function saveFailure(string $message): array
    {
        return ProblemNote::failed('Couldn’t save', $message.' Nothing’s been saved yet.');
    }

    protected function placeholder(): View
    {
        return $this->render();
    }

    public function render(): View
    {
        return view('native.shared-recipe');
    }
}
