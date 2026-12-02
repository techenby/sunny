<x-layouts::auth>
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Verify your email')">
            {{ __('We sent a verification link to') }}
            <span class="mt-1 mb-0.5 block font-medium text-zinc-800 dark:text-white">{{ auth()->user()->email }}</span>
            {{ __('Didn’t get a link? We’ll send a new one.') }}
        </x-auth-header>

        @if (session('status') == 'verification-link-sent')
            <flux:text class="text-center font-medium !dark:text-green-400 !text-green-600">
                {{ __('A new verification link has been sent to your email address.') }}
            </flux:text>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <flux:button type="submit" variant="primary" class="w-full">
                {{ __('Send verification email') }}
            </flux:button>
        </form>

        <div class="flex items-center justify-center gap-1.5 text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Wrong email address?') }}</span>
            <flux:link :href="route('profile.edit')" data-test="change-email-link">{{ __('Change it') }}</flux:link>
            <span class="text-zinc-300 dark:text-zinc-600" aria-hidden="true">·</span>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <flux:link as="button" type="submit" class="cursor-pointer" data-test="logout-button">{{ __('Log out') }}</flux:link>
            </form>
        </div>
    </div>
</x-layouts::auth>
