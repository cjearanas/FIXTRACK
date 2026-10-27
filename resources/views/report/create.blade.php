@extends('layouts.app')

@section('title', 'Report an Issue')

@section('content')

<div class="card report-card">
  <form id="reportForm" action="{{ route('report.store') }}" method="post" enctype="multipart/form-data" novalidate>
    @csrf
    <input type="hidden" name="building" id="building" value="{{ $old['building'] }}">
    <input type="hidden" name="floor" id="floor" value="{{ $old['floor'] }}">
    <input type="hidden" name="room" id="room" value="{{ $old['room'] }}">

    <!-- Stepper -->
    <div class="wiz-head" id="wizHead">
      <button type="button" class="wiz-tab" data-go="1">
        <span class="wiz-num">1</span>
        <span><span class="wiz-title d-block">Building</span><span class="wiz-sub">Choose the building</span></span>
      </button>
      <i class="bi bi-chevron-right wiz-arrow"></i>
      <button type="button" class="wiz-tab" data-go="2">
        <span class="wiz-num">2</span>
        <span><span class="wiz-title d-block">Floor &amp; Room</span><span class="wiz-sub">Where is the problem</span></span>
      </button>
      <i class="bi bi-chevron-right wiz-arrow"></i>
      <button type="button" class="wiz-tab" data-go="3">
        <span class="wiz-num">3</span>
        <span><span class="wiz-title d-block">Concern Details</span><span class="wiz-sub">Describe &amp; upload</span></span>
      </button>
    </div>

    <div class="p-4 p-md-5">
      <div class="report-form">

        @if (count($errorsList))
          <div class="alert alert-danger">
            <ul class="mb-0">
              @foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach
            </ul>
          </div>
        @endif

        <!-- Step 1: building -->
        <section class="wiz-step" data-step="1">
          <div class="wiz-h">Choose the building</div>
          <div class="wiz-p">Tap the building where the problem is.</div>
          <div class="bld-grid">
            @foreach ($buildingImages as $name => $img)
              <button type="button" class="bld-card" data-building="{{ $name }}">
                <img src="{{ $img }}" alt="{{ $name }}" loading="lazy">
                <span class="bld-name">{{ $name }} <i class="bi bi-check-circle-fill"></i></span>
              </button>
            @endforeach
          </div>
        </section>

        <!-- Step 2: floor and room -->
        <section class="wiz-step" data-step="2">
          <div class="wiz-h">Choose the floor and room</div>
          <div class="wiz-p">Pick the floor first, then the room.</div>
          <div class="summary-chip"><i class="bi bi-building"></i> <span id="chipBuilding"></span></div>

          <div class="field-label fw-semibold mb-2">Floor</div>
          <div id="floorChoices" class="choice-grid mb-4"></div>

          <div id="roomWrap" hidden>
            <div class="field-label fw-semibold mb-2">Room</div>
            <div id="roomChoices" class="choice-grid"></div>
          </div>
        </section>

        <!-- Step 3: concern details -->
        <section class="wiz-step" data-step="3">
          <div class="wiz-h">Concern details</div>
          <div class="wiz-p">Tell us what is wrong and attach a photo or video.</div>
          <div class="summary-chip"><i class="bi bi-geo-alt"></i> <span id="chipPlace"></span></div>

          <div class="row g-3 align-items-center mb-4">
            <label for="type" class="col-sm-4 field-label">Concern Type</label>
            <div class="col-sm-8"><select id="type" name="type" class="form-select" required></select></div>

            <label for="item" class="col-sm-4 field-label" id="itemLabel">Item</label>
            <div class="col-sm-8"><select id="item" name="item" class="form-select" required></select></div>

            <label for="item_other" class="col-sm-4 field-label" id="itemOtherLabel" hidden>Specific item</label>
            <div class="col-sm-8" id="itemOtherBox" hidden>
              <input type="text" id="item_other" name="item_other" maxlength="50" class="form-control"
                     placeholder="Type what you want to report (e.g. Water dispenser)" value="{{ $old['item_other'] ?? '' }}">
            </div>
          </div>

          <div class="mb-4">
            <label for="description" class="field-label d-block mb-2">Describe Your Concern <span class="text-danger" title="Required">*</span></label>
            <textarea id="description" name="description" rows="4" maxlength="1000" aria-required="true"
                      placeholder="Tell the maintenance team what is wrong (required)"
                      class="form-control">{{ $old['description'] }}</textarea>
          </div>

          <div class="mb-2">
            <label class="field-label d-block mb-2">Upload Files <span class="text-danger" title="Required">*</span></label>
            <div id="dropzone" class="dropzone d-flex align-items-center gap-3 flex-wrap">
              <i class="bi bi-file-earmark-arrow-up fs-1 text-secondary"></i>
              <div class="flex-grow-1">
                <div class="dz-text">Drag files to upload or</div>
                <div class="dz-hint">Max. file size: {{ \App\Support\Fx::uploadMaxMb() }}MB &middot; Images or videos only &middot; At least 1 required</div>
              </div>
              <button type="button" id="browseBtn" class="btn btn-browse px-4">Browse Files</button>
              <input type="file" id="files" name="files[]" accept="image/*,video/*" multiple hidden>
            </div>
            <div id="fileError" class="text-danger small mt-2"></div>
            <ul id="fileList" class="list-group mt-2"></ul>
          </div>
        </section>

        <div id="wizError" class="wiz-error" role="alert"></div>

        <div class="d-flex justify-content-between mt-3">
          <button type="button" id="prevBtn" class="btn btn-wiz btn-wiz-prev"><i class="bi bi-arrow-left me-1"></i> Previous</button>
          <button type="button" id="nextBtn" class="btn btn-wiz btn-navy">Next <i class="bi bi-arrow-right ms-1"></i></button>
          <button type="submit" id="submitBtn" class="btn btn-wiz btn-navy" hidden>Submit Report <i class="bi bi-send ms-1"></i></button>
        </div>

      </div>
    </div>
  </form>
</div>

@endsection

@push('scripts')
  <script>
    window.FX_REPORT = {!! json_encode([
        'campus'        => $campus,
        'items'         => $items,
        'roomTypes'     => $roomTypes,
        'itemOverrides' => (object) $itemOverrides,
        'old'           => $old,
        'hasErrors'     => count($errorsList) > 0,
    ], JSON_HEX_TAG | JSON_HEX_AMP) !!};
  </script>
  <script src="{{ asset('js/report-wizard.js') }}"></script>
@endpush