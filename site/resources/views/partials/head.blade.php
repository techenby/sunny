@php
    $title ??= null;
    $schemas ??= [];
    $fullTitle = filled($title) ? $title . ' - ' . config('app.name') : config('app.name');
    $description = filled($description ?? null) ? $description : __('Recipes, lists, routines, calendars, and everything in storage, shared with your whole family. On the web, on your phone, and on the wall.');
    $ogImage = asset('images/og-image.png');
    $ogImageAlt = __('SunnyHome: your household, organized');
@endphp

<meta charset="utf-8" />

@if ($sendsUnknownPathsToApp ?? false)
    <script>if (! ['/', '/index.html'].includes(location.pathname)) { location.replace(@js(config('sunny.app_url')) + location.pathname + location.search + location.hash); }</script>
@endif
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $ogImageAlt }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $ogImage }}">
<meta name="twitter:image:alt" content="{{ $ogImageAlt }}">
<link rel="icon" href="/favicons/favicon-96x96.png" type="image/png" sizes="96x96">
<link rel="icon" href="/favicons/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/favicons/apple-touch-icon.png" sizes="180x180">
<link rel="manifest" href="/favicons/site.webmanifest">

@foreach ($schemas as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endforeach

@fonts

@production
    @if (filled(config('services.fathom.site')))
        <script src="https://cdn.usefathom.com/script.js" data-site="{{ config('services.fathom.site') }}" defer></script>
    @endif
@endproduction

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
