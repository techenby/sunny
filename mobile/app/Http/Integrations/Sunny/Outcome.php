<?php

namespace App\Http\Integrations\Sunny;

/**
 * @template T
 */
final readonly class Outcome
{
    /** @param T|null $value */
    private function __construct(public bool $ok, public ?string $message = null, public mixed $value = null) {}

    /**
     * @template V
     *
     * @param  V  $value
     * @return self<V>
     */
    public static function ok(mixed $value): self
    {
        return new self(true, value: $value);
    }

    /** @return self<never> */
    public static function invalid(string $message): self
    {
        return new self(false, $message);
    }

    /** @return self<never> */
    public static function failed(): self
    {
        return new self(false);
    }
}
