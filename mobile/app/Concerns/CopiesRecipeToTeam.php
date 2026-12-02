<?php

namespace App\Concerns;

use App\Actions\CopyRecipeToTeam;
use App\Http\Integrations\Sunny\LocalChanges;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Http\Integrations\Sunny\SunnyTeam;
use App\Models\Recipe;
use App\Models\Team;
use App\Support\ProblemNote;
use App\Support\Toast;
use Illuminate\Support\Str;

trait CopiesRecipeToTeam
{
    use CallsTheServer;

    public bool $showCopy = false;

    public ?int $copyTeamId = null;

    public ?ProblemNote $copyNote = null;

    /** @var array<int, string> */
    public array $copyUuids = [];

    /**
     * @return array<int, string>
     */
    public function copyTeams(): array
    {
        $teamId = $this->recipe['team_id'] ?? null;

        return collect(app(SunnyTeam::class)->choices())->except($teamId)->all();
    }

    public function openCopy(): void
    {
        $teams = $this->copyTeams();

        if ($teams === []) {
            return;
        }

        if (! isset($teams[$this->copyTeamId])) {
            $this->copyTeamId = array_key_first($teams);
        }

        $this->copyNote = null;
        $this->showCopy = true;
    }

    public function closeCopy(): void
    {
        $this->showCopy = false;
        $this->copyNote = null;
    }

    public function pickCopyTeam(int $id): void
    {
        if (isset($this->copyTeams()[$id])) {
            $this->copyTeamId = $id;
            $this->copyNote = null;
        }
    }

    public function copyToTeam(): void
    {
        $recipe = $this->recipe;
        $teams = $this->copyTeams();

        if ($recipe === null || ! isset($teams[$this->copyTeamId])) {
            return;
        }

        $this->copyNote = null;
        $from = Team::query()->where('server', SunnyStore::server())->find($recipe['team_id']);
        $to = Team::query()->where('server', SunnyStore::server())->find($this->copyTeamId);

        if (! $from?->slug || $to === null) {
            $this->copyNote = self::copyFailure(SunnySyncCoordinator::REFRESH_ADVICE);

            return;
        }

        $this->copyUuids[$to->id] ??= (string) Str::uuid();

        $result = $this->callServer(
            fn () => app(CopyRecipeToTeam::class)->handle($from, $recipe['id'], $to, $this->copyUuids[$to->id]),
            hasUnsent: fn (): bool => app(LocalChanges::class)->hasUnsent(Recipe::class, $recipe['id']),
            flush: false,
        );

        if ($result->is(ServerOutcome::Ok)) {
            unset($this->copyUuids[$to->id]);
            $this->showCopy = false;
            Toast::success('Copied to '.$teams[$to->id]);

            return;
        }

        $this->syncIfTheServerDisagreed($result);

        $this->copyNote = ProblemNote::from(
            $result,
            failed: self::copyFailure($result->message('The server couldn’t copy it right now.', [
                403 => 'You no longer have permission to copy this recipe.',
                404 => $recipe['name'].' is no longer on the server.',
                422 => $teams[$to->id].' isn’t one of your teams anymore.',
            ], unconfirmed: 'The server didn’t confirm the copy.')),
            unsent: ProblemNote::unsent('Still sending your changes', 'The server copies what it has, so your latest changes need to reach it first. Nothing’s been copied yet.'),
        );
    }

    private static function copyFailure(string $message): ProblemNote
    {
        return ProblemNote::failed('Couldn’t copy', $message.' Nothing’s been copied yet.');
    }
}
