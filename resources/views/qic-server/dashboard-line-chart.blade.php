@php
    $trendTitle = match ($qicRole) {
        'main-assy' => 'Complaint Baru',
        'auto-line' => 'Pengiriman 3C',
        default => 'Tren Keterlambatan SLA',
    };
    $trend = $qualityTrend ?? [];
    if ($qicRole !== 'quality') {
        $firstWeek = now('Asia/Jakarta')->subWeeks(3)->startOfWeek();
        for ($index = 0; $index < 4; $index++) {
            $start = $firstWeek->copy()->addWeeks($index);
            $trend[$start->toDateString()] = ['label' => $start->format('d/m'), 'count' => 0];
        }
        $trendEvents = $qicRole === 'main-assy'
            ? $activity->filter(fn ($event) => $event->to_status === 'waiting_verification' && $event->from_status !== 'waiting_verification')
                ->reverse()->unique('issue_id')
            : $activity->where('action', 'submit_3c');
        foreach ($trendEvents as $event) {
            $weekKey = $event->created_at?->copy()->setTimezone('Asia/Jakarta')->startOfWeek()->toDateString();
            if (isset($trend[$weekKey])) {
                $trend[$weekKey]['count']++;
            }
        }
    }

    $trend = array_values($trend);
    $trendMax = max(1, ...array_column($trend, 'count'));
    $points = [];
    foreach ($trend as $index => $week) {
        $points[] = [20 + $index * 60, 76 - 51 * $week['count'] / $trendMax];
    }
    $line = implode(' ', array_map(fn ($point) => implode(',', $point), $points));
@endphp

<style>
    .qic-dashboard-surface .qic-line-panel { min-width: 0; padding: 12px; border-radius: 12px; background: linear-gradient(140deg, #102d44, #086777); color: #fff; }
    .qic-line-panel > strong { display: block; font-size: 14px; }
    .qic-line-panel > p { margin: 2px 0 5px; color: #d8f1f4; font-size: 11px; }
    .qic-line-panel svg { display: block; width: 100%; max-height: 105px; }
    .qic-line-panel svg text { fill: #fff; font-size: 11px; font-weight: 600; text-anchor: middle; }
    .qic-line-dates { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); text-align: center; gap: 2px; font-size: 10px; color: #d8f1f4; }
</style>

<section class="qic-line-panel qic-on-dark" aria-label="{{ $trendTitle }} · 4 minggu">
    <strong>{{ $trendTitle }}</strong>
    <p>{{ $qicRole === 'quality' ? 'Tahap selesai terlambat · 4 minggu · WIB' : 'Jumlah per minggu · WIB' }}</p>
    <svg viewBox="0 0 220 85" aria-hidden="true">
        <path d="M15 25H205 M15 50H205 M15 76H205" stroke="#b4e6e8" opacity=".35" fill="none"/>
        <polyline points="{{ $line }}" fill="none" stroke="#8df2de" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        @foreach ($points as $index => [$x, $y])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="4" fill="#d8fff8" stroke="#0a6675" stroke-width="1.5"/>
            <text x="{{ $x }}" y="{{ $y - 9 }}">{{ $trend[$index]['count'] }}</text>
        @endforeach
    </svg>
    <div class="qic-line-dates">
        @foreach ($trend as $week)
            <span>{{ explode('–', $week['label'])[0] }}<span class="sr-only">: {{ $week['count'] }}</span></span>
        @endforeach
    </div>
</section>
