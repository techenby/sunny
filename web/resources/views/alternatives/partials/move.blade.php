<section id="move-over" class="scroll-mt-8 bg-zinc-50 py-16 sm:py-24 dark:border-y dark:border-white/10 dark:bg-zinc-900">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="grid items-end gap-x-16 gap-y-8 lg:grid-cols-2">
            <div>
                <flux:text class="font-semibold text-accent-content">{{ $page['move']['eyebrow'] }}</flux:text>
                <flux:heading level="2" size="2xl" class="mt-3 max-w-[35ch] tracking-tight text-balance">
                    {{ $page['move']['heading'] }}
                </flux:heading>
                <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
                    {{ $page['move']['lead'] }}
                </flux:text>
            </div>

            <flux:callout icon="information-circle" class="bg-white dark:bg-white/5">
                <flux:callout.text>{{ $page['move']['note'] }}</flux:callout.text>
            </flux:callout>
        </div>

        <ol role="list" class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($page['move']['steps'] as $step)
                <li class="flex flex-col rounded-2xl bg-white p-6 ring-1 ring-zinc-950/5 dark:bg-white/5 dark:ring-white/10">
                    <span class="flex size-8 items-center justify-center rounded-full bg-accent/10 text-sm font-semibold text-accent-content">{{ $loop->iteration }}</span>
                    <flux:heading level="3" size="lg" class="mt-4">{{ $step['title'] }}</flux:heading>
                    <flux:text class="mt-2 mb-4 text-pretty">{{ $step['body'] }}</flux:text>

                    @if ($step['tag'])
                        <flux:badge size="sm" class="self-start">{{ $step['tag'] }}</flux:badge>
                    @endif

                    @if ($step['link'])
                        <span class="flex-1"></span>
                        <a href="{{ $step['link']['url'] }}" class="mt-4 flex items-center gap-1.5 border-t border-zinc-950/5 pt-4 text-sm font-medium text-accent-content hover:underline dark:border-white/10">
                            {{ $step['link']['label'] }}
                            <flux:icon.arrow-right variant="micro" />
                        </a>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
