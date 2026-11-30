@props(['title' => null, 'description' => null, 'schemas' => []])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark antialiased">
    <head>
        @include('partials.head', ['title' => $title, 'description' => $description, 'schemas' => $schemas])
    </head>
    <body class="min-h-dvh bg-white text-zinc-950 dark:bg-zinc-900 dark:text-white">
        <div class="isolate">
            @include('partials.public-header')

            <main>
                {{ $slot }}
            </main>

            @include('partials.footer')
        </div>

        @fluxScripts
    </body>
</html>
