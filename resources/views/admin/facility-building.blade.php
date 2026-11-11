@extends('layouts.app')

@section('title', $b->name)

@section('content')

  @include('partials.facility-tabs', ['active' => 'buildings'])
  @include('partials.flash')

  @if (count($errorsList))
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card mb-3">
    <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-semibold d-flex align-items-center gap-2">
        <a href="{{ route('admin.facilities') }}" class="btn btn-sm btn-outline-light" title="Back to Facilities"><i class="bi bi-arrow-left"></i></a>
        <img src="{{ $image }}" alt="" class="rounded" style="width:48px;height:32px;object-fit:cover">
        {{ $b->name }}
        <span class="badge text-bg-{{ $b->active ? 'success' : 'secondary' }}">{{ $b->active ? 'Active' : 'Disabled' }}</span>
      </span>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-light btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#facilityModal"
                data-kind="building" data-id="{{ $b->id }}" data-name="{{ $b->name }}" data-photo="{{ $b->photo ? $image : '' }}">
          <i class="bi bi-pencil-square me-1"></i>Edit building
        </button>
        @unless ($isFac)
        <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#facilityModal"
                data-kind="floor" data-id="0" data-parent="{{ $b->id }}">
          <i class="bi bi-plus-lg me-1"></i>Add floor
        </button>
        @endunless
      </div>
    </div>
    @if (!$b->active)
      <div class="card-body py-2 small text-body-secondary">This building is disabled, so it is hidden from Report an Issue. Enable it on the Facilities page.</div>
    @endif
  </div>

  @forelse ($floors as $f)
    @php
        $rooms = $roomsOf[$f->id] ?? collect();
        $fReports = $roomReports['f:' . $f->name] ?? 0;
    @endphp
    <div class="card mb-3">
      <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 {{ $f->active ? '' : 'fx-dis-row' }}"
           @if (!$f->active) style="cursor:pointer" title="Click to see why it is disabled" data-dis="{{ json_encode($notes['f:' . $f->id], JSON_UNESCAPED_UNICODE) }}" @endif>
        <span class="fw-semibold">
          {{ $isFac ? 'Areas' : $f->name }}
          <span class="badge text-bg-secondary ms-1">{{ count($rooms) }} {{ $isFac ? 'areas' : 'rooms' }}</span>
          @if (!$f->active)<span class="badge text-bg-warning ms-1">Disabled</span>
            <span class="small fw-normal text-body-secondary ms-1"><i class="bi bi-chat-left-text me-1"></i>{{ ($notes['f:' . $f->id]['note'] ?? '') !== '' ? $notes['f:' . $f->id]['note'] : 'No note was written.' }}</span>@endif
        </span>
        <div class="d-flex flex-wrap gap-1">
          <button type="button" class="btn btn-primary btn-sm" {{ $f->active ? '' : 'disabled' }} data-bs-toggle="modal" data-bs-target="#facilityModal"
                  data-kind="room" data-id="0" data-parent="{{ $f->id }}" data-fac="{{ $isFac ? 1 : 0 }}"><i class="bi bi-plus-lg"></i> {{ $isFac ? 'Add areas' : 'Add rooms' }}</button>
          @unless ($isFac)
          <button type="button" class="btn btn-outline-primary btn-sm" {{ $f->active ? '' : 'disabled' }} data-bs-toggle="modal" data-bs-target="#facilityModal"
                  data-kind="floor" data-id="{{ $f->id }}" data-name="{{ $f->name }}"><i class="bi bi-pencil-square"></i> Edit</button>
          <form method="post" action="{{ route('admin.facilities.toggle', ['kind' => 'floor', 'id' => $f->id]) }}" class="d-inline"
                {{ $f->active ? 'data-note-prompt' : 'data-confirm' }}="{{ $f->active ? 'People will no longer be able to report problems on this floor. Its old reports are kept.' : 'People will be able to report problems on this floor again.' }}"
                data-confirm-yes="{{ $f->active ? 'Yes, disable it' : 'Yes, enable it' }}">
            @csrf
            <button type="submit" class="btn btn-sm {{ $f->active ? 'btn-switch-off' : 'btn-switch-on' }}">
              <i class="bi bi-{{ $f->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $f->active ? 'Disable' : 'Enable' }}
            </button>
          </form>
          @endunless
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <tbody>
            @forelse ($rooms as $r)
              @php $rReports = $roomReports['r:' . $f->name . '|' . $r->name] ?? 0; @endphp
              <tr @if (!$r->active) class="fx-dis-row" style="cursor:pointer" title="Click to see why it is disabled" data-dis="{{ json_encode($notes['r:' . $r->id], JSON_UNESCAPED_UNICODE) }}" @endif>
                <td class="ps-3 {{ $r->active ? '' : 'text-body-secondary text-decoration-line-through' }}">{{ $r->name }}</td>
                <td class="text-nowrap">
                  @if (!$r->active)<span class="badge text-bg-warning">Disabled</span>
                    <span class="small text-body-secondary ms-1"><i class="bi bi-chat-left-text me-1"></i>{{ ($notes['r:' . $r->id]['note'] ?? '') !== '' ? $notes['r:' . $r->id]['note'] : 'No note was written.' }}</span>@endif
                </td>
                <td class="text-end text-nowrap pe-3">
                  <button type="button" class="btn btn-outline-primary btn-sm" {{ $r->active ? '' : 'disabled' }} data-bs-toggle="modal" data-bs-target="#facilityModal"
                          data-kind="room" data-id="{{ $r->id }}" data-name="{{ $r->name }}" data-fac="{{ $isFac ? 1 : 0 }}"><i class="bi bi-pencil-square"></i> Edit</button>
                  <form method="post" action="{{ route('admin.facilities.toggle', ['kind' => 'room', 'id' => $r->id]) }}" class="d-inline"
                        {{ $r->active ? 'data-note-prompt' : 'data-confirm' }}="{{ $r->active ? 'People will no longer be able to report problems in this room. Its old reports are kept.' : 'People will be able to report problems in this room again.' }}"
                        data-confirm-yes="{{ $r->active ? 'Yes, disable it' : 'Yes, enable it' }}">
                    @csrf
                    <button type="submit" class="btn btn-sm {{ $r->active ? 'btn-switch-off' : 'btn-switch-on' }}">
                      <i class="bi bi-{{ $r->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $r->active ? 'Disable' : 'Enable' }}
                    </button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td class="text-body-secondary ps-3 py-3">No {{ $isFac ? 'areas' : 'rooms' }} yet. Use “{{ $isFac ? 'Add areas' : 'Add rooms' }}”.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  @empty
    <div class="alert alert-secondary">This {{ $isFac ? 'facility' : 'building' }} has no floors yet. Use <b>Add floor</b> to start.</div>
  @endforelse

@endsection

@section('modals')
  @include('partials.facility-modal')
  @include('partials.facility-disabled-modal')
@endsection

@push('scripts')
  <script src="{{ asset('js/facilities.js') }}?v={{ @filemtime(public_path('js/facilities.js')) ?: time() }}"></script>
@endpush