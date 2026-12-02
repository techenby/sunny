<?php

namespace App\Concerns;

use App\Actions\MoveItemToTeam;
use App\Enums\ItemType;
use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\SunnyStore;
use App\Http\Integrations\Sunny\SunnySyncCoordinator;
use App\Http\Integrations\Sunny\SunnyTeam;
use App\Models\Item;
use App\Models\PendingWrite;
use App\Models\Team;
use App\NativeComponents\Inventory;
use App\Support\ProblemNote;
use App\Support\Toast;
use App\Support\ToastAction;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use JsonException;
use Native\Mobile\Attributes\On;
use RuntimeException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;

trait MovesItemToTeam
{
    use CallsTheServer;

    public bool $showTeamMove = false;

    public ?int $teamMoveTeamId = null;

    /** @var array{kind: string, title: string, message: string}|null */
    public ?array $teamMoveNote = null;

    /**
     * @return array<int, string>
     */
    public function teamMoveTeams(): array
    {
        $teamId = $this->item['team_id'] ?? null;

        return collect(app(SunnyTeam::class)->choices())->except($teamId)->all();
    }

    public function openTeamMove(): void
    {
        $teams = $this->teamMoveTeams();

        if ($teams === []) {
            return;
        }

        if (! isset($teams[$this->teamMoveTeamId])) {
            $this->teamMoveTeamId = array_key_first($teams);
        }

        $this->teamMoveNote = null;
        $this->showTeamMove = true;
    }

    public function closeTeamMove(): void
    {
        $this->showTeamMove = false;
        $this->teamMoveNote = null;
    }

    public function pickTeamMoveTeam(int $id): void
    {
        if (isset($this->teamMoveTeams()[$id])) {
            $this->teamMoveTeamId = $id;
            $this->teamMoveNote = null;
        }
    }

    public function moveToTeam(): void
    {
        $item = $this->item;
        $teams = $this->teamMoveTeams();

        if ($item === null || ! isset($teams[$this->teamMoveTeamId])) {
            return;
        }

        $this->teamMoveNote = null;
        $from = Team::query()->where('server', SunnyStore::server())->find($item['team_id']);
        $to = Team::query()->where('server', SunnyStore::server())->find($this->teamMoveTeamId);

        if (! $from?->slug || $to === null) {
            $this->teamMoveNote = self::teamMoveFailure(SunnySyncCoordinator::REFRESH_ADVICE);

            return;
        }

        $parent = $this->parent;
        $result = $this->callServer(
            fn () => app(MoveItemToTeam::class)->handle($from, $item['id'], $to),
            hasUnsent: fn (): bool => $this->item === null || $this->hasUnsentChangesWithin($this->item['id']),
        );

        $moved = $result->is(ServerOutcome::Ok) || ($result->status() === 404 && $this->arrivedInTeam($item['id'], $to->id));

        if (! $moved) {
            if ($result->is(ServerOutcome::Unconfirmed) || ($result->is(ServerOutcome::Refused) && $result->status() !== 404)) {
                app(SunnySyncCoordinator::class)->dispatch();
            }

            $this->teamMoveNote = match ($result->outcome) {
                ServerOutcome::Redirected => null,
                ServerOutcome::Offline => ProblemNote::offline(),
                ServerOutcome::Unsent => ProblemNote::unsent('Still sending your changes', 'The server moves what it has, so your latest changes need to reach it first. Nothing’s been moved yet.'),
                default => self::teamMoveFailure($result->message('The server couldn’t move it right now.', [
                    403 => 'You no longer have permission to move things in '.($this->teamName() ?? 'this team').'.',
                    404 => $item['name'].' isn’t in '.($this->teamName() ?? 'this team').' on the server anymore.',
                    422 => $teams[$to->id].' isn’t one of your teams anymore.',
                    429 => 'Too many attempts. Please wait before trying again.',
                ], unconfirmed: 'The server didn’t confirm the move.')),
            };

            return;
        }

        $this->showTeamMove = false;
        app(SunnySyncCoordinator::class)->dispatch();
        $notice = ['team_id' => $to->id, 'team' => $teams[$to->id], 'item_id' => $item['id']];

        if ($parent === null) {
            Toast::success('Moved '.$item['name'].' to '.$teams[$to->id]);
            $this->back();

            return;
        }

        Cache::put(self::movedToTeamKey($parent['id']), $notice, now()->addMinutes(5));

        if ($this->data('from') === $parent['id']) {
            $this->back();

            return;
        }

        $this->replace('/inventory/'.$parent['id']);
    }

    public function teamName(): ?string
    {
        $teamId = $this->item['team_id'] ?? null;

        return $teamId === null ? null : (app(SunnyTeam::class)->choices()[$teamId] ?? null);
    }

    public function teamMoveSummary(): string
    {
        $count = count($this->children);
        $team = $this->teamName() ?? 'this team';

        return $count === 0
            ? $this->item['name'].' leaves '.$team.'.'
            : $this->item['name'].' and '.trans_choice('the :count thing inside come|the :count things inside come', $count).' along and leave '.$team.'.';
    }

    public function teamMoveDestination(): string
    {
        return $this->item['type'] === ItemType::Location ? 'Goes with the places in your home' : 'Goes to Not in a place yet';
    }

    /**
     * @param  array{team_id?: int|float|string, item_id?: int|float|string}  $data
     */
    #[On(Toast::ACTION_PRESSED, when: ['actionId' => 'switch-team'])]
    public function switchToMovedTeam(array $data): void
    {
        $teamId = is_numeric($data['team_id'] ?? null) ? (int) $data['team_id'] : null;
        $itemId = is_numeric($data['item_id'] ?? null) ? (int) $data['item_id'] : null;

        if ($teamId === null || ! array_key_exists($teamId, app(SunnyTeam::class)->choices())) {
            return;
        }

        app(SunnyTeam::class)->select($teamId);

        $this->replace($itemId !== null && Item::forActiveTeam()->whereKey($itemId)->exists() ? '/inventory/'.$itemId : '/inventory');
    }

    protected function showMovedToTeam(): void
    {
        $notice = Cache::pull(self::movedToTeamKey((int) $this->param('id')));

        if (is_array($notice)) {
            Toast::success('Moved to '.$notice['team'], action: new ToastAction('Switch', 'switch-team', ['team_id' => $notice['team_id'], 'item_id' => $notice['item_id']]));
        }
    }

    protected function arrivedInTeam(int $itemId, int $teamId): bool
    {
        try {
            app(SunnySyncCoordinator::class)->sync();
        } catch (AuthenticationException|RequestException|FatalRequestException|JsonException|ValidationException|RuntimeException) {
            return false;
        }

        return Item::query()->forCurrentServer()->whereKey($itemId)->value('team_id') === $teamId;
    }

    /**
     * @return array{kind: string, title: string, message: string}
     */
    private static function teamMoveFailure(string $message): array
    {
        return ProblemNote::failed('Couldn’t move it', $message.' Nothing’s been moved yet.');
    }

    protected function hasUnsentChangesWithin(int $id): bool
    {
        $ids = [$id, ...Inventory::descendantIdsOf($id)];

        return PendingWrite::query()->forCurrentServer()->whereIn('resource', ['items', 'item_photos'])->get()
            ->contains(fn (PendingWrite $write): bool => in_array($write->resource === 'items' ? $write->record_id : ($write->payload['item_id'] ?? null), $ids, true));
    }

    private static function movedToTeamKey(int $parentId): string
    {
        return 'inventory.moved-to-team.'.$parentId;
    }
}
