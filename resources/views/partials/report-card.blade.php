{{-- One report as a card (dashboard). $r = Report --}}
@php $p = \App\Services\ReportService::present($r, auth()->user()); @endphp
<div class="col">
  <div class="card h-100 report-row issued-card" role="button" tabindex="0" style="cursor:pointer"
       data-bs-toggle="modal" data-bs-target="#reportModal"
       data-report="{{ json_encode($p['detail'], JSON_UNESCAPED_UNICODE) }}">
    <div class="card-body d-flex flex-column gap-1">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <span class="small text-body-secondary">{{ $r->code }}</span>
        <span class="badge text-bg-{{ $p['badge'] }}">{{ $r->status }}</span>
      </div>
      <div class="fw-semibold">{{ $r->type }}{!! $r->item ? ' &mdash; ' . e($r->item) : '' !!}</div>
      <div class="text-body-secondary small"><i class="bi bi-geo-alt me-1"></i>{{ $r->location }}</div>
      <div class="mt-auto pt-2 d-flex justify-content-between align-items-center small text-body-secondary">
        <span>
          @if (($r->count ?: 1) > 1)<span class="badge text-bg-danger me-1"><i class="bi bi-people-fill me-1"></i>{{ (int) $r->count }}</span>@endif
          @if (!empty($r->files))<i class="bi bi-paperclip"></i>{{ count($r->files) }}@endif
        </span>
        <span>{{ ($r->last_reported_on ?? $r->created_at)->format('M j, Y') }}</span>
      </div>
    </div>
  </div>
</div>
