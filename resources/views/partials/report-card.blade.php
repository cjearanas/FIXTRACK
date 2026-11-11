{{-- One report as a card (dashboard). $r = Report --}}
@php
  $p = \App\Services\ReportService::present($r, auth()->user());
  $n = max(1, (int) ($r->count ?: 1));
  // the more people report the same problem, the more it needs to be prioritized
  $urg = $n >= 5 ? ['urgent', 'Urgent', 'bi-exclamation-octagon-fill']
       : ($n >= 3 ? ['high', 'High priority', 'bi-exclamation-triangle-fill']
       : ($n === 2 ? ['mid', 'Priority', 'bi-exclamation-circle-fill'] : null));
  $first = collect($r->files ?? [])->first(fn($f) => is_array($f) && !empty($f['file']));
  $src = $first ? asset('uploads/' . rawurlencode($first['file'])) : null;
@endphp
<div class="col">
  <div class="card h-100 report-row issued-card {{ $urg ? 'urg-' . $urg[0] : '' }}" role="button" tabindex="0" style="cursor:pointer"
       data-bs-toggle="modal" data-bs-target="#reportModal"
       data-report="{{ json_encode($p['detail'], JSON_UNESCAPED_UNICODE) }}">
    @if ($src)
      <div class="issued-media">
        @if (($first['kind'] ?? 'image') === 'video')
          <video src="{{ $src }}#t=0.1" preload="metadata" muted playsinline></video>
          <span class="issued-play"><i class="bi bi-play-circle-fill"></i></span>
        @else
          <img src="{{ $src }}" alt="" loading="lazy">
        @endif
        @if (count($r->files) > 1)<span class="issued-more"><i class="bi bi-images me-1"></i>{{ count($r->files) }}</span>@endif
      </div>
    @endif
    <div class="card-body d-flex flex-column gap-1">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <span class="small text-body-secondary">{{ $r->code }}</span>
        <span class="badge text-bg-{{ $p['badge'] }}">{{ $r->status }}</span>
      </div>
      @if ($urg)
        <div><span class="urg-badge urg-badge-{{ $urg[0] }}"><i class="bi {{ $urg[2] }} me-1"></i>{{ $urg[1] }} &middot; {{ $n }} reports</span></div>
      @endif
      <div class="fw-semibold">{{ $r->type }}{!! $r->item ? ' &mdash; ' . e($r->item) : '' !!}</div>
      <div class="text-body-secondary small"><i class="bi bi-geo-alt me-1"></i>{{ $r->location }}</div>
      <div class="mt-auto pt-2 d-flex justify-content-between align-items-center small text-body-secondary">
        <span>@if (!empty($r->files))<i class="bi bi-paperclip"></i>{{ count($r->files) }}@endif</span>
        <span>{{ ($r->last_reported_on ?? $r->created_at)->format('M j, Y') }}</span>
      </div>
    </div>
  </div>
</div>