<x-layouts.guest :title="(string) $title" :description="(string) $description">
    <div class="max-w-3xl">
        <flux:heading level="1" size="xl">{{ (string) $heading ?: $title }}</flux:heading>

        @if ($updated_on?->value())
            <flux:text class="mt-2">{{ __('Last updated :date', ['date' => $updated_on->value()->format('F j, Y')]) }}</flux:text>
        @endif

        <div class="text-base text-zinc-500 dark:text-white/70 [&_a]:font-medium [&_a]:text-(--color-accent-content) [&_a]:underline [&_a]:decoration-[color-mix(in_oklab,var(--color-accent-content),transparent_80%)] [&_a]:underline-offset-[6px] [&_a:hover]:decoration-current [&_h2]:mt-10 [&_h2]:text-base [&_h2]:font-medium [&_h2]:text-zinc-800 dark:[&_h2]:text-white [&_ol]:mt-4 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:ps-5 [&_p]:mt-4 [&_strong]:font-medium [&_strong]:text-zinc-800 dark:[&_strong]:text-white [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:ps-5">
            {!! $content !!}
        </div>
    </div>
</x-layouts.guest>
