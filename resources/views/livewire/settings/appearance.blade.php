<section class="w-full">
    <style>
        @media (max-width: 639px) {
            .qic-appearance-options { max-width: 100%; overflow: visible; }
            .qic-appearance-options .qic-appearance-option {
                position: relative;
                min-width: 44px;
                min-height: 44px;
                justify-content: center;
            }
            .qic-appearance-option .qic-appearance-label {
                position: absolute;
                z-index: 10;
                left: 50%;
                bottom: calc(100% + 6px);
                transform: translateX(-50%);
                width: max-content;
                padding: 4px 8px;
                border-radius: 6px;
                background: #12384b;
                color: #fff;
                font-size: 12px;
                opacity: 0;
                pointer-events: none;
            }
            .qic-appearance-option:focus-visible .qic-appearance-label {
                opacity: 1;
            }
        }

        @media (max-width: 639px) and (hover: hover) {
            .qic-appearance-option:hover .qic-appearance-label {
                opacity: 1;
            }
        }
    </style>
    <flux:heading level="2" class="sr-only">{{ __('Pengaturan tampilan') }}</flux:heading>

    <x-settings.layout :heading="__('Tampilan')" :subheading=" __('Pilih tema untuk tampilan Main Assy, Auto Line, dan Quality di browser ini.')">
        <flux:radio.group x-data variant="segmented" class="qic-appearance-options" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun" class="qic-appearance-option">
                <span class="qic-appearance-label">{{ __('Terang') }}</span>
            </flux:radio>
            <flux:radio value="dark" icon="moon" class="qic-appearance-option">
                <span class="qic-appearance-label">{{ __('Gelap') }}</span>
            </flux:radio>
            <flux:radio value="system" icon="computer-desktop" class="qic-appearance-option">
                <span class="qic-appearance-label">{{ __('Ikuti sistem') }}</span>
            </flux:radio>
        </flux:radio.group>
    </x-settings.layout>
</section>
