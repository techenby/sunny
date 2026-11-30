@php
    ['cloud' => $cloud, 'services' => $services, 'totalCents' => $totalCents, 'syncedAt' => $syncedAt] = App\Support\Costs::summary();
@endphp

<x-layouts.guest :title="(string) $title" :description="(string) $description">
    <div class="max-w-2xl">
        <flux:heading size="xl" level="1">{{ (string) $heading ?: $title }}</flux:heading>

        <div class="mt-4 text-base text-zinc-500 dark:text-white/70">
            {!! $content !!}
        </div>

        <flux:table class="mt-8">
            <flux:table.columns>
                <flux:table.column>{{ __('Service') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Per month') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach (array_filter($cloud['items'] ?? []) as $name => $cents)
                    <flux:table.row>
                        <flux:table.cell>{{ __('Laravel Cloud: :name', ['name' => $name]) }}</flux:table.cell>
                        <x-ui.table.money-cell :$cents />
                    </flux:table.row>
                @endforeach

                @foreach ($services as $name => $cents)
                    <flux:table.row>
                        <flux:table.cell>{{ $name }}</flux:table.cell>
                        <x-ui.table.money-cell :$cents />
                    </flux:table.row>
                @endforeach

                <flux:table.row>
                    <flux:table.cell variant="strong">{{ __('Total') }}</flux:table.cell>
                    <x-ui.table.money-cell :cents="$totalCents" variant="strong" />
                </flux:table.row>
            </flux:table.rows>
        </flux:table>

        @if ($syncedAt)
            <flux:text size="sm" class="mt-4">
                {{ __('Laravel Cloud costs are for the :from to :to billing period and update automatically each month. Last updated :date.', [
                    'from' => $cloud['period']['from'] ?? '',
                    'to' => $cloud['period']['to'] ?? '',
                    'date' => $syncedAt->toFormattedDateString(),
                ]) }}
            </flux:text>
        @endif

        <div class="mt-8 flex items-center gap-3">
            <flux:button :href="config('sunny.sponsor_url')" variant="primary" icon="heart">{{ __('Sponsor SunnyHome') }}</flux:button>
            <flux:button :href="config('sunny.github_url')" variant="ghost">{{ __('View the code') }}</flux:button>
        </div>
    </div>
</x-layouts.guest>
