{{-- One report as a table row (Maintenance Log, every role). $r = Report. Clicking it opens the details popup. --}}
@php
    $viewer = auth()->user();
    $showTask = $viewer->isAdmin() || $viewer->isStaff();      // regular users have no assignment info to show
    $p = \App\Services\ReportService::present($r, $viewer);
    $when = $r->last_reported_on ?? $r->created_at;
    $hay = implode(' ', $p['detail']['descriptions'] ?? []);
@endphp
<tr class="report-row" role="button" tabindex="0"
    data-bs-toggle="modal" data-bs-target="#reportModal"
    data-report="{{ json_encode($p['detail'], JSON_UNESCAPED_UNICODE) }}">
  <td class="text-nowrap">{{ $r->code }}</td>
  <td>{{ $r->type }}{!! $r->item ? ' &mdash; ' . e($r->item) : '' !!}
    @if (!empty($r->files))<span class="text-body-secondary small ms-1"><i class="bi bi-paperclip"></i>{{ count($r->files) }}</span>@endif</td>
  <td>{{ $r->location }}</td>
  <td class="text-center" data-order="{{ (int) ($r->count ?: 1) }}">
    @if (($r->count ?: 1) > 1)
      <span class="badge text-bg-danger"><i class="bi bi-people-fill me-1"></i>{{ (int) $r->count }}</span>
    @else
      1
    @endif
  </td>
  <td><span class="badge text-bg-{{ $p['badge'] }}">{{ $r->status }}</span></td>
  @if ($showTask)
  <td>
    @if ($p['line'] !== '')<div class="small"><i class="bi {{ $p['icon'] }} me-1"></i>{{ $p['line'] }}</div>@endif
    @if ($p['line2'] !== '')<div class="small text-body-secondary"><i class="bi bi-check2-circle me-1"></i>{{ $p['line2'] }}</div>@endif
  </td>
  @endif
  <td class="text-nowrap" data-order="{{ $when->format('Y-m-d') }}">{{ $when->format('M j, Y') }}</td>
  <td class="d-none">{{ $hay }}</td>
</tr>