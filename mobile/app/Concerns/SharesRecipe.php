<?php

namespace App\Concerns;

use App\Actions\ShareRecipe;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Models\Team;
use App\Support\ProblemNote;
use App\Support\Toast;
use Native\Mobile\Facades\Share;
use NativePHP\Clipboard\Facades\Clipboard;

trait SharesRecipe
{
    use CallsTheServer;

    public bool $showShare = false;

    /** @var array{kind: string, title: string, message: string}|null */
    public ?array $shareNote = null;

    public bool $shareTurningOff = false;

    public bool $linkCopied = false;

    public function shareUrl(): ?string
    {
        return $this->recipe['share_url'] ?? null;
    }

    public function openShare(): void
    {
        $this->resetShareProblem();
        $this->linkCopied = false;
        $this->showShare = true;
    }

    public function closeShare(): void
    {
        $this->showShare = false;
        $this->resetShareProblem();
    }

    public function turnOnLink(): void
    {
        $this->changeLink(true);
    }

    public function turnOffLink(): void
    {
        $this->changeLink(false);
    }

    public function retryShare(): void
    {
        $this->changeLink(! $this->shareTurningOff);
    }

    public function copyLink(): void
    {
        $url = $this->shareUrl();

        if ($url === null) {
            return;
        }

        $this->linkCopied = Clipboard::writeText($url);

        if (! $this->linkCopied) {
            Toast::error('Unable to copy the link. Please try again.');
        }
    }

    public function sendLink(): void
    {
        $url = $this->shareUrl();

        if ($url !== null) {
            Share::url($this->recipe['name'], '', $url);
        }
    }

    protected function changeLink(bool $shared): void
    {
        $recipe = $this->recipe;

        if ($recipe === null) {
            return;
        }

        $this->resetShareProblem();
        $this->shareTurningOff = ! $shared;
        $this->linkCopied = false;

        $team = Team::query()->where('server', SunnyStore::server())->find($recipe['team_id']);

        if (! $team?->slug) {
            $this->shareNote = $this->shareFailure(SunnySyncCoordinator::REFRESH_ADVICE);

            return;
        }

        $result = $this->callServer(
            fn () => app(ShareRecipe::class)->handle($team, $recipe['id'], $shared),
            hasUnsent: fn (): bool => $recipe['id'] < 0,
            flush: false,
        );

        if ($result->is(ServerOutcome::Ok)) {
            $this->shareTurningOff = false;
            $this->refreshLocalSyncedData();

            return;
        }

        $this->shareNote = match ($result->outcome) {
            ServerOutcome::Redirected => null,
            ServerOutcome::Offline => ProblemNote::offline($this->shareAfterwards()),
            ServerOutcome::Unsent => ProblemNote::unsent('Still sending this recipe', 'It needs to reach the server before it can have a link. '.$this->shareAfterwards()),
            default => $this->shareFailure($result->message('The server couldn’t change the link right now.', [
                403 => 'You no longer have permission to share this recipe.',
                404 => $recipe['name'].' is no longer on the server.',
                422 => 'The server couldn’t change the link right now.',
                429 => 'Too many attempts. Please wait before trying again.',
            ], unconfirmed: 'The server didn’t confirm the change.')),
        };
    }

    /**
     * @return array{kind: string, title: string, message: string}
     */
    protected function shareFailure(string $message): array
    {
        return ProblemNote::failed($this->shareTurningOff ? 'Couldn’t turn off the link' : 'Couldn’t turn on the link', $message.' '.$this->shareAfterwards());
    }

    protected function shareAfterwards(): string
    {
        return $this->shareTurningOff ? 'The link still works for now.' : 'The recipe is still private, and no link has been made.';
    }

    protected function resetShareProblem(): void
    {
        $this->shareNote = null;
        $this->shareTurningOff = false;
    }
}
