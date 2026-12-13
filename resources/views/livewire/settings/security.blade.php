<section class="w-full">
    <flux:heading level="2" class="sr-only">{{ __('Pengaturan keamanan') }}</flux:heading>

    <x-settings.layout :heading="__('Ubah kata sandi')" :subheading="__('Gunakan kata sandi yang panjang dan unik.')">
        <form method="POST" wire:submit="updatePassword" class="mt-6 space-y-6">
            <flux:input
                wire:model="current_password"
                :label="__('Kata sandi saat ini')"
                type="password"
                required
                autocomplete="current-password"
                viewable
            />
            <flux:input
                wire:model="password"
                :label="__('Kata sandi baru')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
            <flux:input
                wire:model="password_confirmation"
                :label="__('Konfirmasi kata sandi')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" data-test="update-password-button">{{ __('Simpan kata sandi') }}</flux:button>
            </div>
        </form>


    </x-settings.layout>

    @if (\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::twoFactorAuthentication()))
        <div class="mt-6">
            <flux:button :href="route('qic.two-factor.settings')">
                {{ __('Kelola autentikasi dua faktor') }}
            </flux:button>
        </div>
    @endif
</section>
