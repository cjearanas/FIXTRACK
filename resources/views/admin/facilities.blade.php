@extends('layouts.app')

@section('title', 'Facilities')

@section('content')

  @include('partials.facility-tabs', ['active' => 'buildings'])
  @include('partials.flash')

  @if (count($errorsList))
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card">
    <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-semibold">Facilities <span class="badge text-bg-secondary ms-1">{{ count($rows) }} buildings</span></span>
      <div class="dropdown">
        <button type="button" class="btn btn-primary btn-sm text-nowrap dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="bi bi-plus-lg me-1"></i>Add facilities
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#facilityModal" data-kind="building" data-id="0">
            <i class="bi bi-building me-2"></i><b>Building</b><small class="d-block text-body-secondary">Then add its floors and rooms</small></button></li>
          <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#facilityModal" data-kind="facility" data-id="0">
            <i class="bi bi-trophy me-2"></i><b>Facility</b><small class="d-block text-body-secondary">Court, canteen, gym, parking...</small></button></li>
        </ul>
      </div>
    </div>

    <div class="card-body fx-dt">
      <p class="text-body-secondary small">
        These are the buildings, floors and rooms people can pick on <b>Report an Issue</b>.
        Open a building to manage its floors and rooms; a facility (court, canteen...) only has its areas. <b>Disable</b> hides something without losing its old reports.
      </p>
      @php $heads = '<th>Building</th><th>Floors</th><th>Rooms / areas</th><th>Reports</th><th>Status</th><th class="text-end">Actions</th>'; @endphp
      <table class="table table-striped table-hover align-middle w-100" id="facTable" data-noun="buildings">
        <thead><tr>{!! $heads !!}</tr></thead>
        <tbody>
          @foreach ($rows as $row)
            @php $b = $row['b']; @endphp
            <tr @if (!$b->active) class="fx-dis-row" style="cursor:pointer" title="Click to see why it is disabled" data-dis="{{ json_encode($row['info'], JSON_UNESCAPED_UNICODE) }}" @else class="fx-act-row" style="cursor:pointer" title="Click to see details" data-act="{{ json_encode($row['act'], JSON_UNESCAPED_UNICODE) }}" @endif>
              <td class="text-nowrap">
                <img src="{{ $row['image'] }}" alt="" class="rounded me-2 align-middle" style="width:48px;height:32px;object-fit:cover">
                @if ($b->active)
                  <a href="{{ route('admin.facilities.building', ['id' => $b->id]) }}" class="fw-semibold text-decoration-none">{{ $b->name }}</a>
                @else
                  <span class="fw-semibold text-body-secondary">{{ $b->name }}</span>
                @endif
                @if ($row['fac'])<span class="badge text-bg-info ms-1">Facility</span>@endif
              </td>
              <td>{{ $row['fac'] ? '-' : $row['floors'] }}</td>
              <td>{{ $row['rooms'] }}</td>
              <td>{{ $row['reports'] }}</td>
              <td><span class="badge text-bg-{{ $b->active ? 'success' : 'secondary' }}">{{ $b->active ? 'Active' : 'Disabled' }}</span>
                @if (!$b->active)
                  <div class="small text-body-secondary mt-1" style="max-width:16rem;white-space:normal"><i class="bi bi-chat-left-text me-1"></i>{{ ($row['info']['note'] ?? '') !== '' ? $row['info']['note'] : 'No note was written.' }}</div>
                @endif
              </td>
              <td class="text-end text-nowrap">
                @if ($b->active)
                  <a href="{{ route('admin.facilities.building', ['id' => $b->id]) }}" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-{{ $row['fac'] ? 'grid' : 'door-open' }}"></i> {{ $row['fac'] ? 'Areas' : 'Floors & rooms' }}
                  </a>
                @else
                  <button type="button" class="btn btn-outline-dark btn-sm" disabled><i class="bi bi-{{ $row['fac'] ? 'grid' : 'door-open' }}"></i> {{ $row['fac'] ? 'Areas' : 'Floors & rooms' }}</button>
                @endif
                <button type="button" class="btn btn-outline-primary btn-sm" {{ $b->active ? '' : 'disabled' }} data-bs-toggle="modal" data-bs-target="#facilityModal"
                        data-kind="building" data-id="{{ $b->id }}" data-name="{{ $b->name }}"
                        data-photo="{{ $b->photo ? $row['image'] : '' }}">
                  <i class="bi bi-pencil-square"></i> Edit
                </button>
                <form method="post" action="{{ route('admin.facilities.toggle', ['kind' => 'building', 'id' => $b->id]) }}" class="d-inline"
                      {{ $b->active ? 'data-note-prompt' : 'data-confirm' }}="{{ $b->active ? 'People will no longer be able to report problems in this building. Its old reports are kept.' : 'People will be able to report problems in this building again.' }}"
                      data-confirm-yes="{{ $b->active ? 'Yes, disable it' : 'Yes, enable it' }}">
                  @csrf
                  <button type="submit" class="btn btn-sm {{ $b->active ? 'btn-switch-off' : 'btn-switch-on' }}">
                    <i class="bi bi-{{ $b->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $b->active ? 'Disable' : 'Enable' }}
                  </button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
        <tfoot><tr>{!! $heads !!}</tr></tfoot>
      </table>
    </div>
  </div>

  @include('partials.facility-history', ['history' => $history])

@endsection

@section('modals')
  @include('partials.facility-modal')
  @include('partials.facility-disabled-modal')
@endsection

@push('head')
  <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net@2.1.8/js/dataTables.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/js/dataTables.bootstrap5.min.js"></script>
  <script src="{{ asset('js/fx-datatable.js') }}"></script>
  <script src="{{ asset('js/facilities.js') }}?v={{ @filemtime(public_path('js/facilities.js')) ?: time() }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () { window.fxDataTable(document.getElementById('facTable'), 'buildings', { columnDefs: [{ targets: -1, orderable: false, searchable: false }] }); });
  </script>
@endpush