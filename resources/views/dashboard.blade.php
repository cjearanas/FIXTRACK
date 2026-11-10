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

      {{-- smaller tiles so four fit in one row; the GSO admin has no User / Maintenance Staff tiles --}}
      <div class="col-6 col-md-3">
        <a href="{{ route('log') }}" data-tour="log" class="{{ $boxBase }} dashboard-box-sm text-bg-dark">
          <i class="bi bi-clipboard-check fs-2"></i>
          Maintenance Log
        </a>
      </div>

      @if ($me->canManageAccounts())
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
      @endif

      <div class="col-6 col-md-3">
        <a href="{{ route('admin.facilities') }}" class="{{ $boxBase }} dashboard-box-sm bg-info text-white">
          <i class="bi bi-buildings fs-2"></i>
          Facilities
        </a>
      </div>

    </div>

    {{-- the open reports come first, then the analytics --}}
    @include('partials.issued-reports')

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

      <div class="col-6 col-md-3">
        <a href="{{ route('log', ['view' => 'assigned']) }}" data-tour="assigned" class="{{ $boxBase }} dashboard-box-sm text-bg-primary">
          <span class="position-absolute top-0 end-0 m-2 small">{{ \App\Services\ReportService::countActiveTasks($me) }}</span>
          <i class="bi bi-tools fs-2"></i>
          Assigned Task
        </a>
      </div>

      <div class="col-6 col-md-3">
        <a href="{{ route('log', ['q' => 'unassigned']) }}" data-tour="available" class="{{ $boxBase }} dashboard-box-sm text-bg-secondary">
          <span class="position-absolute top-0 end-0 m-2 small">{{ \App\Services\ReportService::countAvailable($me) }}</span>
          <i class="bi bi-person-plus fs-2"></i>
          Available Tasks
        </a>
      </div>

      <div class="col-6 col-md-3">
        <a href="{{ route('log') }}" data-tour="log" class="{{ $boxBase }} dashboard-box-sm text-bg-dark">
          <i class="bi bi-clipboard-check fs-2"></i>
          Maintenance Log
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

      <div class="col-6 col-md-3">
        <a href="{{ route('report.create') }}" data-tour="report" class="{{ $boxBase }} dashboard-box-sm text-bg-danger">
          <i class="bi bi-exclamation-triangle fs-2"></i>
          Report an Issue
        </a>
      </div>

      <div class="col-6 col-md-3">
        <a href="{{ route('log') }}" data-tour="log" class="{{ $boxBase }} dashboard-box-sm text-bg-dark">
          <i class="bi bi-clipboard-check fs-2"></i>
          Maintenance Log
        </a>
      </div>

    </div>

  @endif

  @unless ($me->isAdmin())
    @include('partials.issued-reports')
  @endunless

@endsection

@section('modals')
  @include('partials.report-modal')
@endsection

@unless ($me->isAdmin())
  @push('scripts')
    <script>
      window.FX_TOUR = {
        role: @json($me->isStaff() ? 'staff' : 'user'),
        auto: @json(! \App\Services\TutorialState::seen($me)),
        replay: @json(request()->query('tour') === '1'),
        doneUrl: @json(route('tutorial.done')),
        csrf: @json(csrf_token()),
        dashboard: @json(route('dashboard'))
      };
    </script>
    <script src="{{ asset('js/fx-tour.js') }}?v={{ @filemtime(public_path('js/fx-tour.js')) }}"></script>
  @endpush
@endunless