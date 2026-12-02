@props([
    'ref' => null,
    'note',
])

<x-ui.note
    :ref="$ref"
    :tone="match ($note['kind']) { 'offline' => 'offline', 'unsent' => 'info', default => 'error' }"
    :ios="$note['kind'] === 'offline' ? \App\Icons\Ios::WifiSlash : \App\Icons\Ios::ExclamationmarkCircle"
    :android="$note['kind'] === 'offline' ? \App\Icons\Android::WifiOff : \App\Icons\Android::ErrorOutline"
    :title="$note['title']"
    :message="$note['message']"
/>
