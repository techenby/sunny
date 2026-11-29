@php
    $marks = [
        'yes' => ['icon' => 'check', 'class' => 'bg-accent/15 text-accent-content', 'label' => __('Yes')],
        'part' => ['icon' => 'minus', 'class' => 'bg-amber-200/70 text-amber-700 dark:bg-amber-400/20 dark:text-amber-300', 'label' => __('Partly, or with a catch')],
        'no' => ['icon' => 'x-mark', 'class' => 'bg-zinc-400/20 text-zinc-500 dark:text-zinc-400', 'label' => __('Not available')],
    ];

    $groups = [
        __('What your family uses every day') => $page['comparison']['everyday'],
        __('What you\'d gain with SunnyHome') => $page['comparison']['gains'],
    ];
@endphp

<section id="comparison" class="scroll-mt-8 py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <flux:text class="font-semibold text-accent-content">{{ __('Side by side') }}</flux:text>
                <flux:heading level="2" size="2xl" class="mt-3 max-w-[35ch] tracking-tight text-balance">
                    {{ $page['comparison']['heading'] }}
                </flux:heading>
                <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
                    {{ __('What each app offers for the things families use most. We\'ve tried to be accurate; if something\'s changed, let us know.') }}
                </flux:text>
            </div>
            <flux:badge size="sm">{{ $page['comparison']['as_of'] }}</flux:badge>
        </div>

        <div class="mt-12 overflow-hidden rounded-2xl ring-1 ring-zinc-950/10 dark:ring-white/10">
            <div class="grid grid-cols-2 bg-zinc-50 text-sm font-semibold max-sm:hidden sm:grid-cols-[14rem_1fr_1fr] dark:bg-white/5">
                <div class="px-6 py-3.5">{{ __('Feature') }}</div>
                <div class="px-6 py-3.5">{{ $page['name'] }}</div>
                <div class="flex items-center gap-2 px-6 py-3.5">
                    <img src="{{ asset('icon.svg') }}" alt="" class="size-5 rounded" />
                    SunnyHome
                </div>
            </div>

            @foreach ($groups as $group => $rows)
                <div class="border-t border-zinc-950/5 px-6 py-3 text-xs font-semibold tracking-wide text-accent-content uppercase dark:border-white/10">
                    {{ $group }}
                </div>

                @foreach ($rows as $row)
                    <div class="grid grid-cols-2 border-t border-zinc-950/5 text-sm/6 text-zinc-600 sm:grid-cols-[14rem_1fr_1fr] dark:border-white/10 dark:text-zinc-400">
                        <div class="px-6 pt-4 font-medium text-zinc-950 max-sm:col-span-2 sm:py-4 dark:text-white">{{ $row['feature'] }}</div>

                        @foreach (['them' => $page['name'], 'us' => 'SunnyHome'] as $side => $app)
                            <div @class(['flex gap-2.5 px-6 py-4', 'bg-zinc-50/60 dark:bg-white/[0.03]' => $side === 'us'])>
                                <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full {{ $marks[$row[$side]['mark']]['class'] }}">
                                    <flux:icon :icon="$marks[$row[$side]['mark']]['icon']" variant="micro" class="size-3" />
                                    <span class="sr-only">{{ $marks[$row[$side]['mark']]['label'] }}</span>
                                </span>
                                <span>
                                    <span class="block text-xs font-medium text-zinc-500 sm:hidden">{{ $app }}</span>
                                    {{ $row[$side]['text'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @endforeach

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-amber-200 bg-amber-50 px-6 py-4 text-sm/6 text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200">
                <flux:icon.scale variant="mini" class="shrink-0" />
                <span><span class="font-semibold">{{ __('What you\'d give up:') }}</span> {{ $page['comparison']['give_up'] }}</span>
                <a href="#better" class="ml-auto flex items-center gap-1.5 font-semibold whitespace-nowrap hover:underline">
                    {{ $page['better']['heading'] }}
                    <flux:icon.arrow-down variant="micro" />
                </a>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-5 text-sm text-zinc-600 dark:text-zinc-400" aria-hidden="true">
            @foreach ($marks as $mark)
                <span class="flex items-center gap-1.5">
                    <span class="flex size-5 items-center justify-center rounded-full {{ $mark['class'] }}">
                        <flux:icon :icon="$mark['icon']" variant="micro" class="size-3" />
                    </span>
                    {{ $mark['label'] }}
                </span>
            @endforeach
        </div>
    </div>
</section>
