@use('Statamic\Facades\Entry')
@use('Statamic\Facades\Markdown')

@php
    $home = Entry::find($id);

    $schemas = [
        ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'SunnyHome', 'url' => config('app.url')],
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => 'SunnyHome',
            'url' => config('sunny.app_url'),
            'description' => 'Recipes, lists, routines, calendars, and everything in storage, shared with your whole family.',
            'applicationCategory' => 'LifestyleApplication',
            'operatingSystem' => 'Web',
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'USD'],
            'author' => ['@type' => 'Person', 'name' => 'Andy Swick'],
            'sameAs' => [config('sunny.github_url')],
        ],
    ];
@endphp

<x-layouts.marketing :description="$home->get('description')" :schemas="$schemas" sends-unknown-paths-to-app>
    <section class="pt-16 sm:pt-24">
        <div class="mx-auto grid max-w-7xl items-center gap-x-16 gap-y-12 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <flux:heading level="1" size="2xl" class="max-w-[24ch] tracking-tight text-balance sm:text-6xl">
                    {{ $home->get('hero_heading') }}
                </flux:heading>
                <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
                    {{ $home->get('hero_lead') }}
                </flux:text>
                <x-welcome.cta-buttons class="mt-10" />
                <flux:text class="mt-6">
                    {{ __('Free and open source.') }}
                    <flux:link :href="config('sunny.github_url')" external>{{ __('View the code on GitHub') }}</flux:link>
                </flux:text>
            </div>

            <div class="relative lg:pb-24">
                <x-welcome.dashboard-preview class="lg:mr-16" />
                <x-welcome.phone-preview size="sm" class="absolute right-0 bottom-0 w-44 max-lg:hidden" />
            </div>
        </div>
    </section>

    <section id="features" class="scroll-mt-8 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <x-home.section-intro :eyebrow="$home->get('features_eyebrow')" :heading="$home->get('features_heading')" :lead="$home->get('features_lead')" />

            <div class="mt-16 grid gap-x-16 gap-y-12 lg:grid-cols-3">
                @foreach ($home->get('feature_groups', []) as $group)
                    <div class="flex flex-col gap-8 rounded-2xl bg-zinc-50 p-8 dark:bg-white/5 dark:inset-ring dark:inset-ring-white/5">
                        <flux:heading level="3" class="text-zinc-500 dark:text-zinc-400">{{ $group['name'] }}</flux:heading>
                        <dl class="flex flex-col gap-8">
                            @foreach ($group['features'] ?? [] as $feature)
                                <x-home.highlight :icon="$feature['icon']" :title="$feature['name']" :text="$feature['description']" />
                            @endforeach
                        </dl>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="kiosk" class="scroll-mt-8 bg-zinc-50 py-16 sm:py-24 dark:border-y dark:border-white/10 dark:bg-zinc-900">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <x-home.section-intro :eyebrow="$home->get('kiosk_eyebrow')" :heading="$home->get('kiosk_heading')" :lead="$home->get('kiosk_lead')" />

            <x-welcome.kiosk-preview class="mt-16" />

            <dl class="mt-16 grid gap-x-16 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($home->get('kiosk_highlights', []) as $highlight)
                    <x-home.highlight :icon="$highlight['icon']" :title="$highlight['title']" :text="$highlight['text']" />
                @endforeach
            </dl>
        </div>
    </section>

    <section id="mobile" class="scroll-mt-8 py-16 sm:py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-x-16 gap-y-12 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <x-home.section-intro :eyebrow="$home->get('mobile_eyebrow')" :badge="$home->get('mobile_badge')" :heading="$home->get('mobile_heading')" :lead="$home->get('mobile_lead')" />

                <dl class="mt-10 flex flex-col gap-8">
                    @foreach ($home->get('mobile_highlights', []) as $highlight)
                        <x-home.highlight :icon="$highlight['icon']" :title="$highlight['title']" :text="$highlight['text']" />
                    @endforeach
                </dl>
            </div>

            <x-welcome.phone-preview class="mx-auto w-full max-w-72" />
        </div>
    </section>

    <section id="assistant" class="scroll-mt-8 py-16 sm:py-24 dark:border-t dark:border-white/10">
        <div class="mx-auto grid max-w-7xl items-center gap-x-16 gap-y-12 px-6 lg:grid-cols-2 lg:px-8">
            <x-welcome.assistant-preview class="max-lg:order-last" />

            <div>
                <x-home.section-intro :eyebrow="$home->get('assistant_eyebrow')" :heading="$home->get('assistant_heading')" :lead="$home->get('assistant_lead')" />

                <ul role="list" class="mt-10 flex flex-col gap-4 text-base/7 text-zinc-600 dark:text-zinc-400">
                    @foreach ($home->get('assistant_examples', []) as $example)
                        <li class="flex gap-3">
                            <flux:icon.check variant="micro" class="h-lh shrink-0 text-accent-content" />
                            {{ $example }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section id="built-by" class="scroll-mt-8 border-t border-zinc-950/5 py-16 sm:py-24 dark:border-white/10">
        <div class="mx-auto grid max-w-7xl items-center gap-x-16 gap-y-12 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <x-home.section-intro :eyebrow="$home->get('maker_eyebrow')" :heading="$home->get('maker_heading')" />

                <div class="text-lg text-pretty text-zinc-500 dark:text-white/70 [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:text-zinc-950 dark:[&_a:hover]:text-white [&_p]:mt-6 [&_p]:max-w-[48ch]">
                    {!! Markdown::parse((string) $home->get('maker_bio')) !!}
                </div>

                <div class="mt-10 flex flex-wrap gap-3">
                    @foreach ($home->get('maker_links', []) as $link)
                        <a href="{{ $link['url'] }}" class="rounded-full border border-zinc-950/10 px-4 py-1.5 text-sm text-zinc-600 hover:border-zinc-950/20 hover:text-zinc-950 dark:border-white/10 dark:text-zinc-400 dark:hover:border-white/20 dark:hover:text-white">{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </div>

            <div class="mx-auto w-full max-w-80 [--padding:--spacing(2)] [--radius:var(--radius-2xl)] rounded-(--radius) bg-zinc-950/5 p-(--padding) ring-1 ring-zinc-950/5 ring-inset dark:bg-white/5 dark:ring-white/10">
                <img src="https://github.com/techenby.png" alt="{{ $home->get('maker_photo_alt') }}" class="aspect-square w-full rounded-[calc(var(--radius)-var(--padding))] object-cover shadow-lg ring-1 ring-zinc-950/10 dark:shadow-none dark:ring-white/10" />
            </div>
        </div>
    </section>

    <section class="border-t border-zinc-950/5 py-16 sm:py-24 dark:border-white/10">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="text-center">
                <flux:heading level="2" size="2xl" class="mx-auto max-w-[35ch] tracking-tight text-balance">
                    {{ $home->get('closing_heading') }}
                </flux:heading>
                @if (filled($home->get('closing_lead')))
                    <flux:text size="xl" class="mx-auto mt-6 max-w-[48ch] text-pretty">
                        {{ $home->get('closing_lead') }}
                    </flux:text>
                @endif
                <x-welcome.cta-buttons class="mt-10 justify-center" />
            </div>
        </div>
    </section>
</x-layouts.marketing>
