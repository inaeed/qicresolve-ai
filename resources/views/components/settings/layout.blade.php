<div class="qic-settings-panel">
    <flux:heading size="lg">{{ $heading ?? '' }}</flux:heading>
    <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>
    <div class="mt-5 w-full max-w-lg">
        {{ $slot }}
    </div>
</div>
