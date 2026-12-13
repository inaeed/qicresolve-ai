<x-layouts::auth title="Autentikasi dua faktor">
    @php($account = auth()->user())
    <section class="mx-auto max-w-2xl space-y-6 p-6">
        <flux:heading size="xl">Autentikasi dua faktor</flux:heading>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif

        @if (! $account->two_factor_secret)
            <p>Siapkan aplikasi autentikator untuk memindai kode QR.</p>
            <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                @csrf
                <flux:button type="submit" variant="primary">Mulai pengaturan</flux:button>
            </form>
        @elseif (! $account->hasEnabledTwoFactorAuthentication())
            <p>Pindai kode QR, lalu masukkan enam digit dari aplikasi autentikator.</p>
            <div class="inline-block rounded bg-white p-3">{!! $account->twoFactorQrCodeSvg() !!}</div>
            <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}" class="space-y-4">
                @csrf
                <flux:input name="code" label="Kode autentikator" inputmode="numeric"
                    autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required />
                <flux:button type="submit" variant="primary">Aktifkan</flux:button>
            </form>
        @else
            <p>Autentikasi dua faktor aktif.</p>
            <details>
                <summary class="cursor-pointer">Lihat kode pemulihan</summary>
                <ul class="mt-3 space-y-1 font-mono">
                    @foreach ($account->recoveryCodes() as $code)
                        <li>{{ $code }}</li>
                    @endforeach
                </ul>
            </details>
            <form method="POST" action="{{ url('/user/two-factor-recovery-codes') }}">
                @csrf
                <flux:button type="submit">Ganti semua kode pemulihan</flux:button>
            </form>
        @endif

        @if ($account->two_factor_secret)
            <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                @csrf
                @method('DELETE')
                <flux:button type="submit">{{ $account->hasEnabledTwoFactorAuthentication() ? 'Nonaktifkan' : 'Batalkan pengaturan' }}</flux:button>
            </form>
        @endif
        <flux:link :href="route('security.edit')">Kembali ke Keamanan</flux:link>
    </section>
</x-layouts::auth>
