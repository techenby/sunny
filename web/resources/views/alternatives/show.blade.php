<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark antialiased">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="min-h-dvh bg-white text-zinc-950 dark:bg-zinc-900 dark:text-white">
        <div class="isolate">
            @include('layouts.partials.public-header')

            <main>
                <section class="pt-16 pb-16 sm:pt-20 sm:pb-24">
                    <div class="mx-auto grid max-w-7xl items-center gap-x-16 gap-y-12 px-6 lg:grid-cols-2 lg:px-8">
                        <div>
                            <flux:text class="font-semibold text-accent-content">{{ __(':name alternative', ['name' => $page['name']]) }}</flux:text>
                            <flux:heading level="1" size="2xl" class="mt-4 max-w-[24ch] tracking-tight text-balance sm:text-6xl">
                                {{ $page['headline'] }}
                            </flux:heading>
                            <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
                                {{ $page['lead'] }}
                            </flux:text>

                            @if ($page['closing'])
                                <flux:callout variant="warning" icon="exclamation-triangle" class="mt-8 max-w-xl">
                                    <flux:callout.text>{{ $page['closing'] }}</flux:callout.text>
                                </flux:callout>
                            @endif

                            <div class="mt-10 flex flex-wrap items-center gap-3">
                                @auth
                                    <flux:button :href="route('dashboard')" variant="primary">{{ __('Open your dashboard') }}</flux:button>
                                @else
                                    <flux:button :href="route('register')" variant="primary">{{ __('Get started') }}</flux:button>
                                @endauth
                                <flux:button href="#move-over" variant="ghost" icon:trailing="arrow-down">
                                    {{ __('How to move your family over') }}
                                </flux:button>
                            </div>
                        </div>

                        <x-welcome.dashboard-preview />
                    </div>
                </section>

                @if ($page['closing'])
                    @include('alternatives.partials.move', ['page' => $page])
                    @include('alternatives.partials.comparison', ['page' => $page])
                @else
                    @include('alternatives.partials.comparison', ['page' => $page])
                    @include('alternatives.partials.move', ['page' => $page])
                @endif

                <section id="better" class="scroll-mt-8 bg-zinc-50 py-16 sm:py-24 dark:border-y dark:border-white/10 dark:bg-zinc-900">
                    <div class="mx-auto max-w-7xl px-6 lg:px-8">
                        <flux:text class="font-semibold text-accent-content">{{ __('Being honest') }}</flux:text>
                        <flux:heading level="2" size="2xl" class="mt-3 max-w-[35ch] tracking-tight text-balance">
                            {{ $page['better']['heading'] }}
                        </flux:heading>
                        <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
                            {{ $page['better']['lead'] }}
                        </flux:text>

                        <div class="mt-12 grid gap-6 lg:grid-cols-3">
                            @foreach ($page['better']['cards'] as $card)
                                <div class="flex flex-col rounded-2xl bg-white p-6 ring-1 ring-zinc-950/5 dark:bg-white/5 dark:ring-white/10">
                                    <flux:icon :icon="$card['icon']" class="text-accent-content" />
                                    <flux:heading level="3" size="lg" class="mt-4">{{ $card['title'] }}</flux:heading>
                                    <flux:text class="mt-2 mb-4 text-pretty">{{ $card['body'] }}</flux:text>
                                    <p class="mt-auto border-t border-zinc-950/5 pt-4 text-sm/6 text-zinc-600 dark:border-white/10 dark:text-zinc-400">
                                        <span class="font-semibold text-zinc-950 dark:text-white">{{ __('In SunnyHome:') }}</span>
                                        {{ $card['instead'] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section id="note" class="scroll-mt-8 py-16 sm:py-24">
                    <div class="mx-auto grid max-w-7xl items-center gap-x-16 gap-y-12 px-6 lg:grid-cols-2 lg:px-8">
                        <div>
                            <flux:text class="font-semibold text-accent-content">{{ __('A note from the maker') }}</flux:text>
                            <flux:heading level="2" size="2xl" class="mt-3 max-w-[35ch] tracking-tight text-balance">
                                {{ $page['note']['heading'] }}
                            </flux:heading>
                            @foreach ($page['note']['paragraphs'] as $paragraph)
                                <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
                                    @if ($loop->first)
                                        {!! __('I\'m :name.', ['name' => '<a href="https://techenby.com" class="underline underline-offset-4 hover:text-zinc-950 dark:hover:text-white">Andy Swick</a>']) !!}
                                    @endif
                                    {{ $paragraph }}
                                </flux:text>
                            @endforeach
                            <p class="mt-6 font-medium">
                                Andy Swick
                                <span class="block text-sm font-normal text-zinc-600 dark:text-zinc-400">{{ __('Maker of SunnyHome') }}</span>
                            </p>
                        </div>

                        <div class="mx-auto w-full max-w-80 [--padding:--spacing(2)] [--radius:var(--radius-2xl)] rounded-(--radius) bg-zinc-950/5 p-(--padding) ring-1 ring-zinc-950/5 ring-inset dark:bg-white/5 dark:ring-white/10">
                            <img src="https://github.com/techenby.png" alt="Andy Swick" class="aspect-square w-full rounded-[calc(var(--radius)-var(--padding))] object-cover shadow-lg ring-1 ring-zinc-950/10 dark:shadow-none dark:ring-white/10" />
                        </div>
                    </div>
                </section>

                <section id="faq" class="scroll-mt-8 bg-zinc-50 py-16 sm:py-24 dark:border-y dark:border-white/10 dark:bg-zinc-900">
                    <div class="mx-auto max-w-7xl px-6 lg:px-8">
                        <div class="text-center">
                            <flux:text class="font-semibold text-accent-content">{{ __('Questions') }}</flux:text>
                            <flux:heading level="2" size="2xl" class="mx-auto mt-3 max-w-[35ch] tracking-tight text-balance">
                                {{ __('Before you switch') }}
                            </flux:heading>
                            <flux:text size="xl" class="mx-auto mt-6 max-w-[48ch] text-pretty">
                                {{ __('Something else on your mind?') }}
                                <flux:link href="https://github.com/techenby/sunnyhome/issues" external>{{ __('Ask on GitHub') }}</flux:link>.
                            </flux:text>
                        </div>

                        <dl class="mt-12 gap-6 sm:columns-2">
                            @foreach ($page['faq'] as $question => $answer)
                                <div class="mb-6 break-inside-avoid rounded-2xl bg-white p-6 ring-1 ring-zinc-950/5 dark:bg-white/5 dark:ring-white/10">
                                    <dt class="text-lg/7 font-medium">{{ $question }}</dt>
                                    <dd class="mt-2 text-base/7 text-pretty text-zinc-600 dark:text-zinc-400">{{ $answer }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </section>

                <section class="py-16 sm:py-24">
                    <div class="mx-auto max-w-7xl px-6 text-center lg:px-8">
                        <flux:heading level="2" size="2xl" class="mx-auto max-w-[35ch] tracking-tight text-balance">
                            {{ $page['final']['heading'] }}
                        </flux:heading>
                        <flux:text size="xl" class="mx-auto mt-6 max-w-[48ch] text-pretty">
                            {{ $page['final']['lead'] }}
                        </flux:text>
                        <x-welcome.cta-buttons class="mt-10 justify-center" />
                    </div>
                </section>
            </main>

            @include('layouts.partials.footer')
        </div>

        @fluxScripts
    </body>
</html>
