@props(['title' => null, 'description' => null, 'sendsUnknownPathsToApp' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $title, 'description' => $description, 'sendsUnknownPathsToApp' => $sendsUnknownPathsToApp])
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-zinc-800">
        <div class="mx-auto max-w-4xl px-6 py-10">
            <div class="mb-8 flex items-center gap-3">
                <a href="/">
                    <flux:avatar :src="asset('icon.svg')" />
                </a>
                <flux:heading size="lg">{{ config('app.name') }}</flux:heading>
            </div>

            {{ $slot }}
        </div>

        @include('partials.footer')

        <x-screensize />

        @livewireScripts
        @fluxScripts
    </body>
</html>
