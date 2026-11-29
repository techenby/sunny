@use('Laradocs\Icons\Icon')
@php
    $cardHref = (string) ($href ?? '#');
    $cardTitle = (string) ($title ?? '');
    $cardIcon = isset($icon) ? (string) $icon : null;
    $cardBody = trim((string) ($slot ?? ($description ?? '')));
@endphp
<a class="sunny-card" href="{{ $cardHref }}"><span class="sunny-card-head">@if($cardIcon)<span class="sunny-card-icon">{!! Icon::render($cardIcon) !!}</span>@endif<span class="sunny-card-title">{{ $cardTitle }}</span><span class="sunny-card-arrow" aria-hidden="true">&rarr;</span></span>@if($cardBody !== '')<span class="sunny-card-body">{{ $cardBody }}</span>@endif</a>
