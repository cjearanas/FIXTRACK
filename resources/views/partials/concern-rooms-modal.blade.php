{{-- Choose the rooms a concern type is offered in. Built by public/js/concerns.js from window.FX_SCOPE --}}
<div class="modal fade" id="roomsModal" tabindex="-1" aria-labelledby="roomsModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form method="post" action="{{ route('admin.concerns.rooms') }}" class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="roomsModalTitle">Rooms</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        @csrf
        <input type="hidden" name="type_id" id="rm-type" value="0">

        <div class="form-check">
          <input class="form-check-input" type="radio" name="scope" id="rm-all" value="all" checked>
          <label class="form-check-label" for="rm-all">All rooms where it fits <span class="text-body-secondary small">(the usual rules decide)</span></label>
        </div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="radio" name="scope" id="rm-sel" value="selected">
          <label class="form-check-label" for="rm-sel">Only the rooms I tick below</label>
        </div>
        <div class="form-text mb-2" id="rm-note"></div>

        <div id="rm-picker">
          <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
            <input type="search" class="form-control form-control-sm" id="rm-search" placeholder="Search rooms…" style="max-width:16rem">
            <span class="small text-body-secondary ms-auto" id="rm-count">0 rooms chosen</span>
          </div>
          <div id="rm-tree" class="border rounded p-2" style="max-height:50vh;overflow:auto"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>
