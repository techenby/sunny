@use('App\Support\SunnyApp')

<header class="px-6 py-4 lg:px-8">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-6">
        <flux:brand href="/" :logo="asset('icon.svg')" name="SunnyHome" />

        <nav class="flex items-center gap-8 text-sm font-medium text-zinc-600 max-md:hidden dark:text-zinc-400">
            <a href="/#features" class="hover:text-zinc-950 dark:hover:text-white">{{ __('Features') }}</a>
            <a href="/#kiosk" class="hover:text-zinc-950 dark:hover:text-white">{{ __('Kiosk') }}</a>
            <a href="/#mobile" class="hover:text-zinc-950 dark:hover:text-white">{{ __('Mobile') }}</a>
            <a href="/#assistant" class="hover:text-zinc-950 dark:hover:text-white">{{ __('AI assistant') }}</a>
        </nav>

        <div class="flex items-center gap-2">
            <flux:button :href="SunnyApp::url('login')" variant="ghost" size="sm">{{ __('Log in') }}</flux:button>
            <flux:button :href="SunnyApp::url('register')" size="sm">{{ __('Register') }}</flux:button>
        </div>
    </div>
</header>
