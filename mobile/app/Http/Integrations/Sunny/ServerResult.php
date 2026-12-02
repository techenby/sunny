<?php

namespace App\Http\Integrations\Sunny;

use Saloon\Http\Response;

final readonly class ServerResult
{
    public const string LOCKED = 'Unable to read your saved login. Unlock your device and try again.';

    public function __construct(
        public ServerOutcome $outcome,
        public mixed $value = null,
        public ?Response $response = null,
        public ?string $redirectTo = null,
    ) {}

    public function ok(): bool
    {
        return $this->outcome === ServerOutcome::Ok;
    }

    public function is(ServerOutcome $outcome): bool
    {
        return $this->outcome === $outcome;
    }

    public function status(): ?int
    {
        return $this->response?->status();
    }

    /**
     * @param  array<int, string>  $statuses
     */
    public function message(string $fallback, array $statuses = [], ?string $unconfirmed = null): string
    {
        return match ($this->outcome) {
            ServerOutcome::Locked => self::LOCKED,
            ServerOutcome::Unconfirmed => $unconfirmed ?? $fallback,
            ServerOutcome::Refused => $statuses[$this->status()] ?? match ($this->status()) {
                403 => 'You can’t do that in this team anymore.',
                422 => $this->firstError() ?? $fallback,
                429 => 'Too many attempts. Please wait a minute and try again.',
                default => $fallback,
            },
            default => $fallback,
        };
    }

    public function firstError(?string $field = null): ?string
    {
        if ($this->status() !== 422) {
            return null;
        }

        $errors = $this->response->json('errors') ?? [];
        $first = ($field === null ? collect($errors)->flatten() : collect($errors[$field] ?? []))->first();

        return is_string($first) ? $first : null;
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    public function fieldErrors(array $fields): array
    {
        return $this->status() === 422
            ? collect($this->response->json('errors') ?? [])->only($fields)->map(fn (mixed $messages): string => (string) collect($messages)->first())->all()
            : [];
    }
}
