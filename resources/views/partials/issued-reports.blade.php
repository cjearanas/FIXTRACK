{{-- Issued Report: the same open reports (and order) as the Maintenance Log --}}
<div class="card mt-4" data-tour="issued">
  <div class="card-header bg-dark text-white fw-semibold py-3">Issued Report</div>
  <div class="list-group list-group-flush report-scroll" data-visible="4">
    @foreach ($reports as $report)
      @include('partials.report-row', ['r' => $report, 'border' => $me->isAdmin() ? null : 'border-primary'])
    @endforeach

    @if ($reports->isEmpty())
      <div class="list-group-item text-body-secondary">No open reports.</div>
    @endif
  </div>
</div>