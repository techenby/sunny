<?php

namespace App\Concerns;

use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;
use App\Support\Offline;

trait DescribesCalendarFeedFailures
{
    use CallsTheServer;

    protected function feedFailureMessage(ServerResult $result, string $action): ?string
    {
        return match ($result->outcome) {
            ServerOutcome::Ok, ServerOutcome::Redirected => null,
            ServerOutcome::Offline => Offline::message(),
            default => $result->message('The server couldn’t '.$action.' right now. Try again in a moment.', [
                403 => 'You can’t change this team’s calendars.',
                404 => 'This calendar has already been removed.',
                422 => $result->firstError() ?? 'Check the form and try again.',
                429 => 'Too many attempts. Please wait before trying again.',
            ], unconfirmed: 'The server sent back something unexpected. Try again in a moment.'),
        };
    }
}
