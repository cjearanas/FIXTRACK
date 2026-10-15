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
    <div class="alert alert-{{ $sub === '1' ? 'success' : 'info' }} alert-dismissible fade show" role="alert">
      @if ($sub === 'merged')
        This issue was already reported, so your report was added to it.
        It now has <strong>{{ (int) request('n', 2) }} reports</strong> and is prioritized.
      @elseif ($sub === 'self')
        You already reported this issue, so your new photos and details were added to your existing report.
      @else
        Your report was submitted and is now <strong>Under Review</strong>.
      @endif
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="card">
    <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-semibold">{{ $pageTitle }}</span>

      <span class="small text-white-50">Click a row to open its details</span>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs px-3 pt-2" role="tablist">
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
          <div class="p-3 fx-dt">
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