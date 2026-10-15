{{-- One report row. $r = Report. Optional $border = a fixed border colour class (the dashboard uses one). --}}
@php
    $p = \App\Services\ReportService::present($r, auth()->user());
    $borderClass = $border ?? ('border-' . $p['badge']);
@endphp
<div class="list-group-item list-group-item-action report-row border-start border-3 {{ $borderClass }} d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2"
     role="button" tabindex="0" style="cursor:pointer"
     data-bs-toggle="modal" data-bs-target="#reportModal"
     data-report="{{ json_encode($p['detail'], JSON_UNESCAPED_UNICODE) }}">
  <div>
    <div class="small text-body-secondary">{{ $r->code }}</div>
    <div><strong>Concern Type:</strong> {{ $r->type }}{!! $r->item ? ' &mdash; ' . e($r->item) : '' !!}
      @if (!empty($r->files))<span class="text-body-secondary small ms-1"><i class="bi bi-paperclip"></i>{{ count($r->files) }}</span>@endif</div>
    <div class="text-body-secondary"><strong>Location:</strong> {{ $r->location }}</div>
    @if ($p['line'] !== '')
      <div class="small text-body-secondary"><i class="bi {{ $p['icon'] }} me-1"></i>{{ $p['line'] }}</div>
    @endif
    @if ($p['line2'] !== '')
      <div class="small text-body-secondary"><i class="bi bi-check2-circle me-1"></i>{{ $p['line2'] }}</div>
    @endif
  </div>
  <div>
    @if (($r->count ?: 1) > 1)
      <span class="badge text-bg-danger me-2"><i class="bi bi-people-fill me-1"></i>{{ (int) $r->count }} reports</span>
    @endif
    <span class="badge text-bg-{{ $p['badge'] }} me-2">{{ $r->status }}</span>
    <span class="text-body-secondary">{{ ($r->last_reported_on ?? $r->created_at)->format('M j, Y') }}</span>
  </div>
</div>
