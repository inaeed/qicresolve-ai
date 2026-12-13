<x-layouts::auth>
    <div class="space-y-6">
        <flux:heading size="xl">Verifikasi dua faktor</flux:heading>
        <form method="POST" action="{{ url('/two-factor-challenge') }}" class="space-y-4">
            @csrf
            <flux:input name="code" label="Kode dari aplikasi autentikator" inputmode="numeric"
                autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" autofocus required />
            <flux:button type="submit" variant="primary">Verifikasi</flux:button>
        </form>
        <details>
            <summary class="cursor-pointer">Gunakan kode pemulihan</summary>
            <form method="POST" action="{{ url('/two-factor-challenge') }}" class="mt-4 space-y-4">
                @csrf
                <flux:input name="recovery_code" label="Kode pemulihan" autocomplete="off" required />
                <flux:button type="submit">Verifikasi kode pemulihan</flux:button>
            </form>
        </details>
    </div>
</x-layouts::auth>
