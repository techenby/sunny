<x-layouts.guest :title="__('Page not found')" sends-unknown-paths-to-app>
    <flux:heading level="1" size="xl">{{ __('Page not found') }}</flux:heading>
    <flux:text size="lg" class="mt-4">
        {{ __('That page isn\'t here.') }} <flux:link href="/">{{ __('Go to the home page') }}</flux:link>
    </flux:text>
</x-layouts.guest>
