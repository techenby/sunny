@props(['icon', 'title', 'text'])

<div>
    <dt class="flex items-center gap-3 text-base/7 font-semibold">
        <flux:icon :icon="$icon" class="shrink-0 text-accent-content" />
        {{ $title }}
    </dt>
    <dd class="mt-2 text-base/7 text-pretty text-zinc-600 dark:text-zinc-400">{{ $text }}</dd>
</div>
