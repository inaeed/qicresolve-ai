@if ($count > 0)
    <span class="qic-badge danger" title="{{ $count }} pembaruan belum dibaca">
        {{ $count > 99 ? '99+' : $count }}<span class="sr-only"> pembaruan belum dibaca</span>
    </span>
@endif
