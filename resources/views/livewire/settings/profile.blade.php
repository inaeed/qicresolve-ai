<section class="w-full">
    <flux:heading level="2" class="sr-only">{{ __('Pengaturan profil') }}</flux:heading>

    <x-settings.layout :heading="__('Profil')" :subheading="__('Perbarui nama dan email akun QICResolve.')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Nama lengkap')" type="text" required autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" :readonly="app()->isProduction()" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Email belum diverifikasi.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Kirim ulang email verifikasi.') }}
                            </flux:link>
                        </flux:text>

                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Simpan perubahan') }}</flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <details class="qic-settings-danger">
                <summary>Hapus akun</summary>
                <livewire:settings.delete-user-form />
            </details>
        @endif
    </x-settings.layout>
</section>
