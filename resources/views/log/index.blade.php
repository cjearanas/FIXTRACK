@extends('layouts.app')

@section('title', $pageTitle)

@php
    // Column headings; admin and staff also see who the task is assigned to. The last column is hidden (lets search find descriptions).
    $showTask = $me->isAdmin() || $me->isStaff();
    $heads = '<th>Report ID</th><th>Concern</th><th>Location</th><th class="text-center">Reports</th><th>Status</th>'
           . ($showTask ? '<th>Task</th>' : '')
           . '<th>Last reported</th><th class="d-none">Details</th>';
@endphp

@section('content')

  @include('partials.flash')
  @include('partials.task-alerts')

  @if (request()->has('submitted'))
    @php $sub = (string) request('submitted'); @endphp
    <div class="alert alert-{{ in_array($sub, ['1','many']) ? 'success' : 'info' }} alert-dismissible fade show" role="alert">
      @if ($sub === 'merged')
        This issue was already reported, so your report was added to it.
        It now has <strong>{{ (int) request('n', 2) }} reports</strong> and is prioritized.
      @elseif ($sub === 'many')
        Your <strong>{{ (int) request('n', 1) }} reports</strong> were submitted and are now <strong>Under Review</strong>.
      @elseif ($sub === 'self')
        You already reported this issue, so your new photos and details were added to your existing report.
      @else
        Your report was submitted and is now <strong>Under Review</strong>.
      @endif
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="card">
    <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" data-tour="log-head">
      <span class="fw-semibold">{{ $pageTitle }}</span>

      <span class="d-flex flex-wrap align-items-center gap-3">
        <span class="small text-white-50">Click a row to open its details</span>
        @if ($me->isAdmin())
          <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#reportToolsModal">
            <i class="bi bi-printer me-1"></i>Print / Export
          </button>
        @endif
      </span>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs px-3 pt-2" role="tablist" data-tour="log-tabs">
      @foreach ($tabs as $id => $tab)
        <li class="nav-item" role="presentation">
          <button class="nav-link {{ $loop->first ? 'active' : '' }}"
                  data-bs-toggle="tab" data-bs-target="#tab-{{ $id }}"
                  type="button" role="tab">
            {{ $tab['label'] }}
            <span class="badge text-bg-secondary ms-2">{{ $tab['reports']->count() }}</span>
          </button>
        </li>
      @endforeach
    </ul>

    <!-- Tab content -->
    <div class="tab-content">
      @foreach ($tabs as $id => $tab)
        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $id }}" role="tabpanel">
          <div class="p-3 fx-dt" data-tour="log-table">
            <table class="table table-striped table-hover align-middle w-100 fx-log-table" data-noun="reports">
              <thead><tr>{!! $heads !!}</tr></thead>
              <tbody>
                @foreach ($tab['reports'] as $report)
                  @include('partials.report-table-row', ['r' => $report])
                @endforeach
              </tbody>
              <tfoot><tr>{!! $heads !!}</tr></tfoot>
            </table>
          </div>
        </div>
      @endforeach
    </div>
  </div>

@endsection

@section('modals')
  @include('partials.report-modal')

  @if ($me->isAdmin())
    <div class="modal fade" id="reportToolsModal" tabindex="-1" aria-labelledby="reportToolsTitle" aria-hidden="true">
      <div class="modal-dialog">
        <form class="modal-content" method="get" id="reportToolsForm">
          <div class="modal-header">
            <h5 class="modal-title" id="reportToolsTitle">Print or export reports</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="small text-body-secondary">
              Covers {{ $me->adminOffice() ? 'the ' . $me->adminOffice() . ' reports' : 'all reports' }}. Leave a filter empty to include everything.
            </p>
            <div class="mb-3">
              <label for="rt-status" class="form-label">Status</label>
              <select id="rt-status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (\App\Support\Fx::STATUSES as $label => $st)
                  <option value="{{ $label }}">{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label for="rt-from" class="form-label">Filed from</label>
                <input type="date" id="rt-from" name="from" class="form-control">
              </div>
              <div class="col-6">
                <label for="rt-to" class="form-label">Filed until</label>
                <input type="date" id="rt-to" name="to" class="form-control">
              </div>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="rt-audit" checked>
              <label class="form-check-label" for="rt-audit">Include the audit trail in the printed report</label>
            </div>
            <input type="hidden" name="audit" id="rt-audit-val" value="1">
          </div>
          <div class="modal-footer flex-wrap justify-content-between">
            <div class="d-flex gap-2">
              <button type="submit" formaction="{{ route('log.export') }}" name="kind" value="reports" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>Export reports (Excel)
              </button>
              <button type="submit" formaction="{{ route('log.export') }}" name="kind" value="audit" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>Export audit trail (Excel)
              </button>
            </div>
            <button type="submit" formaction="{{ route('log.print') }}" formtarget="_blank" class="btn btn-dark">
              <i class="bi bi-printer me-1"></i>Open printable report
            </button>
          </div>
        </form>
      </div>
    </div>
    <script>
      document.getElementById('rt-audit').addEventListener('change', function () {
        document.getElementById('rt-audit-val').value = this.checked ? '1' : '0';
      });
    </script>
  @endif
@endsection

@push('head')
  <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush
@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net@2.1.8/js/dataTables.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/js/dataTables.bootstrap5.min.js"></script>
  <script src="{{ asset('js/fx-datatable.js') }}"></script>
  <script src="{{ asset('js/admin-log.js') }}"></script>
@endpush