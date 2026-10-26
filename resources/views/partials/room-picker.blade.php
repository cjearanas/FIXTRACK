{{-- Pick "all rooms" or tick rooms. $p = id prefix. Built by public/js/concerns.js (initRoomPicker) from window.FX_SCOPE.tree --}}
<div class="form-check">
  <input class="form-check-input" type="radio" name="scope" id="{{ $p }}-all" value="all" checked>
  <label class="form-check-label" for="{{ $p }}-all">{{ $allLabel ?? 'All rooms where it fits' }} <span class="text-body-secondary small">(the usual rules decide)</span></label>
</div>
<div class="form-check mb-2">
  <input class="form-check-input" type="radio" name="scope" id="{{ $p }}-sel" value="selected">
  <label class="form-check-label" for="{{ $p }}-sel">Only the rooms I tick below</label>
</div>
<div class="form-text mb-2" id="{{ $p }}-note"></div>

<div id="{{ $p }}-box">
  <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
    <input type="search" class="form-control form-control-sm" id="{{ $p }}-search" placeholder="Search rooms…" style="max-width:16rem">
    <span class="small text-body-secondary ms-auto" id="{{ $p }}-count">0 rooms chosen</span>
  </div>
  <div id="{{ $p }}-tree" class="border rounded p-2" style="max-height:40vh;overflow:auto"></div>
</div>
