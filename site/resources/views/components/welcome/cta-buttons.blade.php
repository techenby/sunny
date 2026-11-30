@use('App\Support\SunnyApp')

<div {{ $attributes->class('flex items-center gap-3') }}>
    <flux:button :href="SunnyApp::url('register')" variant="primary">{{ __('Get started') }}</flux:button>
    <flux:button :href="SunnyApp::url('login')" variant="ghost">{{ __('Log in') }}</flux:button>
</div>
