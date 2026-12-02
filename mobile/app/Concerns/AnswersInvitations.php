<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;
use App\Http\Integrations\Sunny\SunnyTeams;
use App\Models\Invitation;
use App\NativeComponents\Preferences;
use App\Support\InvitationExpiry;
use App\Support\Offline;
use App\Support\Toast;
use Native\Mobile\Attributes\Computed;

trait AnswersInvitations
{
    use CallsTheServer;

    /**
     * @return list<array{code: string, team: string, inviter: string|null, initials: string, expires: string, sent: string|null}>
     */
    #[Computed]
    public function invitations(): array
    {
        return Invitation::query()->pending()->get()
            ->map(fn (Invitation $invitation): array => [
                'code' => $invitation->code,
                'team' => $invitation->team_name,
                'inviter' => $invitation->inviter_name,
                'initials' => Preferences::initials($invitation->inviter_name ?? $invitation->team_name),
                'expires' => InvitationExpiry::label($invitation->expires_at),
                'sent' => $invitation->created_at?->diffForHumans(),
            ])
            ->all();
    }

    public function acceptInvitation(string $code): void
    {
        $invitation = Invitation::query()->pending()->find($code);

        if ($invitation === null) {
            return;
        }

        $result = $this->callServer(fn () => app(SunnyTeams::class)->accept($invitation));

        $result->is(ServerOutcome::Ok)
            ? Toast::success('You joined '.$invitation->team_name)
            : $this->invitationFailed($invitation, $result);

        $this->invitationsChanged();
    }

    public function declineInvitation(string $code): void
    {
        $invitation = Invitation::query()->pending()->find($code);

        if ($invitation === null) {
            return;
        }

        $result = $this->callServer(fn () => app(SunnyTeams::class)->decline($invitation));

        $result->is(ServerOutcome::Ok)
            ? Toast::success('Declined the invitation to '.$invitation->team_name)
            : $this->invitationFailed($invitation, $result);

        $this->invitationsChanged();
    }

    protected function invitationsChanged(): void
    {
        unset($this->invitations);
    }

    private function invitationFailed(Invitation $invitation, ServerResult $result): void
    {
        if (in_array($result->status(), [404, 422], true)) {
            $invitation->delete();
            Toast::error($result->firstError() ?? 'That invitation isn’t there anymore.');
        } elseif ($result->is(ServerOutcome::Offline)) {
            Toast::error(Offline::message());
        } elseif (! $result->is(ServerOutcome::Redirected)) {
            Toast::error($result->teamMessage('The server couldn’t answer the invitation right now. Please try again.'));
        }
    }
}
