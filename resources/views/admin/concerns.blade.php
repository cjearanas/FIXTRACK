@extends('layouts.app')

@section('title', 'Concern types & items')

@section('content')
@php
  // an icon for every concern type and item, picked from its name (Bootstrap Icons)
  $fxIcon = function (string $n): string {
      $map = [
          'elevator door' => 'door-open', 'elevator' => 'arrow-down-up', 'button panel' => 'record-circle', 'alarm' => 'bell-fill',
          'fan' => 'fan', 'air condition' => 'snow', 'electric' => 'lightning-charge-fill', 'furniture' => 'archive', 'device' => 'pc-display',
          'leaking' => 'droplet-fill', 'broken window' => 'window', 'cleaning' => 'stars', 'fire' => 'fire', 'structure' => 'building',
          'light' => 'lightbulb-fill', 'bulb' => 'lightbulb-fill', 'whiteboard' => 'easel', 'table' => 'table', 'chair' => 'person-workspace',
          'system unit' => 'pc', 'cpu' => 'pc', 'monitor' => 'display', 'keyboard' => 'keyboard', 'mouse' => 'mouse', 'tv' => 'tv', 'printer' => 'printer',
          'internet' => 'wifi', 'network' => 'wifi', 'cctv' => 'camera-video', 'faucet' => 'droplet', 'toilet' => 'badge-wc', 'sink' => 'droplet-half',
          'pipe' => 'water', 'drain' => 'water', 'glass' => 'window', 'frame' => 'window-stack', 'lock' => 'lock', 'curtain' => 'layout-sidebar-inset',
          'hose' => 'fire', 'spill' => 'droplet', 'trash' => 'trash3', 'garbage' => 'trash3', 'dirty' => 'stars', 'handrail' => 'signpost-split', 'steps' => 'layers',
          'ceiling' => 'house', 'wall' => 'paint-bucket', 'paint' => 'paint-bucket', 'door' => 'door-closed', 'floor' => 'grid-3x3', 'tile' => 'grid-3x3',
          'other' => 'three-dots',
      ];
      $n = strtolower($n);
      foreach ($map as $k => $v) {
          if (str_contains($n, $k)) { return 'bi-' . $v; }
      }
      return 'bi-tools';
  };
@endphp


  @include('partials.facility-tabs', ['active' => 'concerns'])
  @include('partials.flash')

  @if (count($errorsList))
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card mb-3">
    <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-semibold">Concern types &amp; items <span class="badge text-bg-secondary ms-1">{{ count($types) }} types</span></span>
      <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#concernModal"
              data-kind="type" data-id="0">
        <i class="bi bi-plus-lg me-1"></i>Add concern type
      </button>
    </div>
    <div class="card-body py-2 small text-body-secondary">
      These are the choices people see on <b>Report an Issue</b>. <b>Disable</b> hides something without losing old reports.
      Standard types keep their name, but you can disable them or change their items. Which items a room offers also depends on the room
      (for example offices have no whiteboard), so a standard item can be missing from some rooms on purpose; items you add show in every room that offers the type.
    </div>
  </div>

  @foreach ($types as $t)
    @php
      $rows = $items[$t->id] ?? [];
      $isBuiltin = in_array($t->name, $builtin, true);
      $tReports = $reportsByType[$t->name] ?? 0;
      $sc = $scopes[$t->id] ?? ['scope' => 'all', 'rooms' => []];
    @endphp
    <div class="card mb-3 concern-card">
      <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">
          <i class="bi {{ $fxIcon($t->name) }} concern-ico me-1"></i>{{ $t->name }}
          <span class="badge dept-badge dept-{{ strtolower($t->department) }} ms-1">{{ $t->department }}</span>
          <span class="badge text-bg-light border ms-1">{{ count($rows) }} items</span>
          @if ($isBuiltin)<span class="badge text-bg-light border ms-1">Standard</span>@endif
          @if (!$t->active)<span class="badge text-bg-warning ms-1">Disabled</span>@endif
        </span>
        <div class="d-flex flex-wrap gap-1">
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#concernModal"
                  data-kind="item" data-id="0" data-parent="{{ $t->id }}"><i class="bi bi-plus-lg"></i> Add items</button>
          @if (!$isBuiltin)
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#concernModal"
                    data-kind="type" data-id="{{ $t->id }}" data-name="{{ $t->name }}" data-department="{{ $t->department }}"
                    data-dept-locked="{{ $tReports ? 1 : 0 }}"><i class="bi bi-pencil-square"></i> Edit</button>
          @endif
          @if ($t->name !== 'Other')
            <form method="post" action="{{ route('admin.concerns.toggle', ['kind' => 'type', 'id' => $t->id]) }}" class="d-inline"
                  data-confirm="{{ $t->active ? 'People will no longer be able to choose this concern type. Old reports are kept.' : 'People will be able to choose this concern type again.' }}"
                  data-confirm-yes="{{ $t->active ? 'Yes, disable it' : 'Yes, enable it' }}">
              @csrf
              <button type="submit" class="btn btn-sm {{ $t->active ? 'btn-switch-off' : 'btn-switch-on' }}">
                <i class="bi bi-{{ $t->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $t->active ? 'Disable' : 'Enable' }}
              </button>
            </form>
          @endif
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <tbody>
            @forelse ($rows as $i)
              @php $iReports = $reportsByItem[$t->name . '|' . $i->name] ?? 0; $prot = $i->name === 'Other'; @endphp
              <tr>
                <td class="ps-3 {{ $i->active ? '' : 'text-body-secondary text-decoration-line-through' }}"><i class="bi {{ $fxIcon($i->name) }} concern-ico me-2"></i>{{ $i->name }}</td>
                <td class="text-nowrap">
                  @if (!$i->active)<span class="badge text-bg-warning">Disabled</span>@endif
                </td>
                <td class="text-end text-nowrap pe-3">
                  @if (!$prot)
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#concernModal"
                            data-kind="item" data-id="{{ $i->id }}" data-name="{{ $i->name }}" data-builtin="{{ $i->base !== null ? 1 : 0 }}"><i class="bi bi-pencil-square"></i> Edit</button>
                    <form method="post" action="{{ route('admin.concerns.toggle', ['kind' => 'item', 'id' => $i->id]) }}" class="d-inline"
                          data-confirm="{{ $i->active ? 'People will no longer be able to choose this item. Old reports are kept.' : 'People will be able to choose this item again.' }}"
                          data-confirm-yes="{{ $i->active ? 'Yes, disable it' : 'Yes, enable it' }}">
                      @csrf
                      <button type="submit" class="btn btn-sm {{ $i->active ? 'btn-switch-off' : 'btn-switch-on' }}">
                        <i class="bi bi-{{ $i->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $i->active ? 'Disable' : 'Enable' }}
                      </button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td class="text-body-secondary ps-3 py-3">No items yet. Use “Add items”. A type without items is not shown to people.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  @endforeach

  @include('partials.facility-history', ['history' => $history])

@endsection

@section('modals')
  @include('partials.concern-modal')
@endsection

@push('scripts')
  <script>
    window.FX_SCOPE = { tree: {!! json_encode($tree, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}, types: {!! json_encode($scopes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_FORCE_OBJECT) !!},
      items: {!! json_encode($itemScopes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_FORCE_OBJECT) !!} };
  </script>
  <script src="{{ asset('js/concerns.js') }}"></script>
@endpush