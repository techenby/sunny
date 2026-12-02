<x-layouts::auth>
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Confirm password')"
            :description="__('For your security, enter your password again to continue.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <div class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-white/10 dark:bg-white/5" data-test="confirm-password-account">
                <flux:avatar size="sm" circle :name="auth()->user()->name" :initials="auth()->user()->initials()" />
                <flux:text variant="strong" class="truncate font-medium">{{ auth()->user()->email }}</flux:text>
            </div>

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">
                {{ __('Confirm') }}
            </flux:button>
        </form>

        <div class="-mt-2 text-center text-sm">
            <flux:link variant="subtle" :href="route('dashboard')" wire:navigate data-test="confirm-password-cancel">
                {{ __('Cancel') }}
            </flux:link>
        </div>
    </div>
</x-layouts::auth>
