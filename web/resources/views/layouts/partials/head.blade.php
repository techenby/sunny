<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@head

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@isset($kioskAppearance)
    <x-kiosk.appearance :appearance="$kioskAppearance" />
@else
    @fluxAppearance
@endisset
@stack('head')
