<section class="qic-card"><h2>{{ $evidenceTitle ?? 'Evidence' }}</h2>
<div class="qic-evidence-grid qic-evidence-grid-saved">
@forelse($attachments as $file)
<article class="qic-evidence-card">
@if(str_starts_with($file->mime,'image/'))
<a href="{{ route('qic.evidence.show',$file) }}" target="_blank" rel="noopener"><img src="{{ route('qic.evidence.show',$file) }}" alt="{{ $file->original_name }}" loading="lazy" class="qic-photo"></a>
@elseif($file->mime==='application/pdf')
<details><summary>Pratinjau PDF</summary><iframe src="{{ route('qic.evidence.show',$file) }}" title="{{ $file->original_name }}" loading="lazy"></iframe></details>
@endif
<strong style="overflow-wrap:anywhere">{{ $file->original_name }}</strong><p class="qic-small qic-muted">{{ $file->category }} · {{ number_format($file->size/1024,1) }} KiB · #{{ $file->id }}</p>
<div class="qic-actions"><a class="qic-button qic-secondary qic-small-button" href="{{ route('qic.evidence.show',$file) }}" target="_blank" rel="noopener">Buka berkas</a><a class="qic-button qic-secondary qic-small-button" href="{{ route('qic.evidence.show',[$file,'download'=>1]) }}">Unduh</a></div>
</article>
@empty<p>Belum ada evidence pada bagian ini.</p>@endforelse
</div></section>
