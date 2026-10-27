@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $boxBase = 'dashboard-box h-100 position-relative d-flex flex-column align-items-center justify-content-center gap-2 rounded text-decoration-none fw-bold text-uppercase';
@endphp

@section('content')

  @include('partials.flash')
  @include('partials.task-alerts')

  @if ($me->isAdmin())

    <!-- ================= ADMIN DASHBOARD ================= -->
    <div class="row g-3">

      <div class="col-md-8">
        <div class="h-100 bg-dark text-white rounded p-3 fs-4 fw-semibold">Hello, {{ $me->first_name }}!</div>
      </div>

      <div class="col-md-4">
        <div class="h-100 bg-secondary text-white rounded p-3 fw-semibold d-flex align-items-center justify-content-center">
          Issues Reported: {{ \App\Services\ReportService::count($me) }}
        </div>
      </div>

      {{-- smaller tiles so four fit in one row; the GSO admin has no tiles (the sidebar links to the Maintenance Log) --}}
      @if ($me->canManageAccounts())
        <div class="col-6 col-md-3">
          <a href="{{ route('log') }}" class="{{ $boxBase }} dashboard-box-sm text-bg-dark">
            <i class="bi bi-clipboard-check fs-2"></i>
            Maintenance Log
          </a>
        </div>

        <div class="col-6 col-md-3">
          <a href="{{ route('admin.accounts', ['type' => 'user']) }}" class="{{ $boxBase }} dashboard-box-sm text-bg-secondary">
            <i class="bi bi-person-fill fs-2"></i>
            User
          </a>
        </div>

        <div class="col-6 col-md-3">
          <a href="{{ route('admin.accounts', ['type' => 'staff']) }}" class="{{ $boxBase }} dashboard-box-sm text-bg-primary">
            <i class="bi bi-person-gear fs-2"></i>
            Maintenance Staff
          </a>
        </div>

        <div class="col-6 col-md-3">
          <a href="{{ route('admin.facilities') }}" class="{{ $boxBase }} dashboard-box-sm bg-info text-white">
            <i class="bi bi-buildings fs-2"></i>
            Facilities
          </a>
        </div>
      @endif


    </div>

    @include('partials.admin-analytics', ['a' => $analytics])

  @elseif ($me->isStaff())

    <!-- ================= MAINTENANCE STAFF DASHBOARD ================= -->
    <div class="row g-3 justify-content-center">

      <div class="col-md-8">
        <div class="h-100 bg-dark text-white rounded p-3 fs-4 fw-semibold">Hello, {{ $me->first_name }}!</div>
      </div>

      <div class="col-md-4">
        <div class="h-100 bg-secondary text-white rounded p-3 fw-semibold d-flex align-items-center justify-content-center">
          Current Task: {{ \App\Services\ReportService::countActiveTasks($me) }} / {{ \App\Support\Fx::MAX_ACTIVE_JOBS }}
        </div>
      </div>

      <div class="col-md-4">
        <a href="{{ route('log') }}" class="{{ $boxBase }} text-bg-dark">
          <i class="bi bi-clipboard-check fs-1"></i>
          Maintenance Log
        </a>
      </div>

      <div class="col-md-4">
        <a href="{{ route('log', ['q' => 'unassigned']) }}" class="{{ $boxBase }} text-bg-secondary">
          <span class="position-absolute top-0 end-0 m-2 small">{{ \App\Services\ReportService::countAvailable($me) }}</span>
          <i class="bi bi-person-plus fs-1"></i>
          Available Tasks
        </a>
      </div>

      <div class="col-md-4">
        <a href="{{ route('log', ['view' => 'assigned']) }}" class="{{ $boxBase }} text-bg-primary">
          <span class="position-absolute top-0 end-0 m-2 small">{{ \App\Services\ReportService::countActiveTasks($me) }}</span>
          <i class="bi bi-tools fs-1"></i>
          Assigned Task
        </a>
      </div>

    </div>

  @else

    <!-- ================= USER DASHBOARD ================= -->
    <div class="row g-3 justify-content-center">

      <div class="col-md-8">
        <div class="h-100 bg-dark text-white rounded p-3 fs-4 fw-semibold">Hello, {{ $me->first_name }}!</div>
      </div>

      <div class="col-md-4">
        <div class="h-100 bg-secondary text-white rounded p-3 fw-semibold d-flex align-items-center justify-content-center">
          Issues Reported: {{ \App\Services\ReportService::countReportedBy($me) }}
        </div>
      </div>

      <div class="col-md-4">
        <a href="{{ route('report.create') }}" class="{{ $boxBase }} text-bg-danger">
          <i class="bi bi-exclamation-triangle fs-1"></i>
          Report an Issue
        </a>
      </div>

      <div class="col-md-4">
        <a href="{{ route('log') }}" class="{{ $boxBase }} text-bg-dark">
          <i class="bi bi-clipboard-check fs-1"></i>
          Maintenance Log
        </a>
      </div>

      @foreach (\App\Support\Fx::STATUSES as $label => $s)
        <div class="col-md-4">
          <a href="{{ route('log') }}#tab-{{ $s['tab'] }}" class="{{ $boxBase }} text-bg-{{ $s['badge'] }}">
            <span class="position-absolute top-0 end-0 m-2 small">{{ \App\Services\ReportService::count($me, $label) }}</span>
            <i class="bi {{ $s['icon'] }} fs-1"></i>
            {{ $label === 'Resolved' ? 'Resolved Issue' : $label }}
          </a>
        </div>
      @endforeach

    </div>

  @endif

  <!-- Issued Report: the same reports (and order) as the Maintenance Log -->
  <div class="card mt-4">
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

@endsection

@section('modals')
  @include('partials.report-modal')
@endsection