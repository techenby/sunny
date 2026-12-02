<?php

namespace App\Support;

use App\Http\Integrations\Sunny\ServerOutcome;
use App\Http\Integrations\Sunny\ServerResult;

final readonly class ProblemNote
{
    public function __construct(
        public string $kind,
        public string $title,
        public string $message,
    ) {}

    public static function offline(?string $extra = null): self
    {
        return new self('offline', Offline::TITLE, Offline::ADVICE.($extra === null ? '' : ' '.$extra));
    }

    public static function unsent(string $title, string $message): self
    {
        return new self('unsent', $title, $message);
    }

    public static function failed(string $title, string $message): self
    {
        return new self('failed', $title, $message);
    }

    public static function from(ServerResult $result, self $failed, ?self $unsent = null, ?self $offline = null): ?self
    {
        return match ($result->outcome) {
            ServerOutcome::Ok, ServerOutcome::Redirected => null,
            ServerOutcome::Offline => $offline ?? self::offline(),
            ServerOutcome::Unsent => $unsent ?? $failed,
            default => $failed,
        };
    }
}
