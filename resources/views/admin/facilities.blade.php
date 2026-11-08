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
      <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#facilityModal"
              data-kind="building" data-id="0">
        <i class="bi bi-plus-lg me-1"></i>Add building
      </button>
    </div>

    <div class="card-body fx-dt">
      <p class="text-body-secondary small">
        These are the buildings, floors and rooms people can pick on <b>Report an Issue</b>.
        Open a building to manage its floors and rooms. <b>Disable</b> hides something without losing its old reports.
      </p>
      @php $heads = '<th>Building</th><th>Floors</th><th>Rooms</th><th>Reports</th><th>Status</th><th class="text-end">Actions</th>'; @endphp
      <table class="table table-striped table-hover align-middle w-100" id="facTable" data-noun="buildings">
        <thead><tr>{!! $heads !!}</tr></thead>
        <tbody>
          @foreach ($rows as $row)
            @php $b = $row['b']; @endphp
            <tr>
              <td class="text-nowrap">
                <img src="{{ $row['image'] }}" alt="" class="rounded me-2 align-middle" style="width:48px;height:32px;object-fit:cover">
                <a href="{{ route('admin.facilities.building', ['id' => $b->id]) }}" class="fw-semibold text-decoration-none">{{ $b->name }}</a>
              </td>
              <td>{{ $row['floors'] }}</td>
              <td>{{ $row['rooms'] }}</td>
              <td>{{ $row['reports'] }}</td>
              <td><span class="badge text-bg-{{ $b->active ? 'success' : 'secondary' }}">{{ $b->active ? 'Active' : 'Disabled' }}</span></td>
              <td class="text-end text-nowrap">
                <a href="{{ route('admin.facilities.building', ['id' => $b->id]) }}" class="btn btn-outline-dark btn-sm">
                  <i class="bi bi-door-open"></i> Floors &amp; rooms
                </a>
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#facilityModal"
                        data-kind="building" data-id="{{ $b->id }}" data-name="{{ $b->name }}"
                        data-photo="{{ $b->photo ? $row['image'] : '' }}">
                  <i class="bi bi-pencil-square"></i> Edit
                </button>
                <form method="post" action="{{ route('admin.facilities.toggle', ['kind' => 'building', 'id' => $b->id]) }}" class="d-inline"
                      data-confirm="{{ $b->active ? 'People will no longer be able to report problems in this building. Its old reports are kept.' : 'People will be able to report problems in this building again.' }}"
                      data-confirm-yes="{{ $b->active ? 'Yes, disable it' : 'Yes, enable it' }}">
                  @csrf
                  <button type="submit" class="btn btn-sm {{ $b->active ? 'btn-switch-off' : 'btn-switch-on' }}">
                    <i class="bi bi-{{ $b->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $b->active ? 'Disable' : 'Enable' }}
                  </button>
                </form>
                <form method="post" action="{{ route('admin.facilities.delete', ['kind' => 'building', 'id' => $b->id]) }}" class="d-inline"
                      data-confirm="{{ $row['reports'] > 0 ? 'This building has ' . $row['reports'] . ' ' . ($row['reports'] === 1 ? 'report' : 'reports') . '. Are you sure you want to remove it? Its floors and rooms will be removed too. The old reports are kept, but this cannot be undone.' : 'This removes the building with all its floors and rooms. It cannot be undone.' }}"
                      data-confirm-yes="Yes, remove it">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Remove</button>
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
@endsection

@push('head')
  <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net@2.1.8/js/dataTables.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/js/dataTables.bootstrap5.min.js"></script>
  <script src="{{ asset('js/fx-datatable.js') }}"></script>
  <script src="{{ asset('js/facilities.js') }}"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () { window.fxDataTable(document.getElementById('facTable'), 'buildings', { columnDefs: [{ targets: -1, orderable: false, searchable: false }] }); });
  </script>
@endpush