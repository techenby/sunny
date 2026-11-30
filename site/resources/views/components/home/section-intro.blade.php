@props(['eyebrow' => null, 'badge' => null, 'heading', 'lead' => null])

<div {{ $attributes }}>
    @if (filled($eyebrow) && filled($badge))
        <div class="flex items-center gap-3">
            <flux:text class="font-semibold text-accent-content">{{ $eyebrow }}</flux:text>
            <flux:badge size="sm" color="amber">{{ $badge }}</flux:badge>
        </div>
    @elseif (filled($eyebrow))
        <flux:text class="font-semibold text-accent-content">{{ $eyebrow }}</flux:text>
    @endif
    <flux:heading level="2" size="2xl" class="mt-3 max-w-[35ch] tracking-tight text-balance">
        {{ $heading }}
    </flux:heading>
    @if (filled($lead))
        <flux:text size="xl" class="mt-6 max-w-[48ch] text-pretty">
            {{ $lead }}
        </flux:text>
    @endif
</div>
