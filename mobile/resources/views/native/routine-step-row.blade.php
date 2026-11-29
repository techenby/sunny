@use('App\Icons\Android')
@use('App\Icons\Ios')

<row class="w-full items-start gap-3">
    <icon
        :ios="$step['completed'] ? Ios::CheckmarkCircleFill : Ios::Circle"
        :android="$step['completed'] ? Android::CheckCircle : Android::RadioButtonUnchecked"
        :size="22"
        :class="$step['completed'] ? 'text-theme-primary' : 'text-theme-outline'"
    />
    <text :class="$step['completed'] ? 'flex-1 text-base text-theme-on-surface-variant line-through' : 'flex-1 text-base text-theme-on-surface'">{{ $step['name'] }}</text>
    @if ($step['completed'] && $justTicked === $step['id'])
        <text ref="routine-step-{{ $step['id'] }}-just-ticked" font="medium" class="rounded-md bg-theme-primary/15 px-2 py-1 text-xs text-theme-primary-text">Ticked off just now</text>
    @endif
</row>
