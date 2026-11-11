{{-- Details of a disabled building / floor / room. Filled in by public/js/facilities.js (click a disabled row). --}}
<div class="modal fade" id="disModal" tabindex="-1" aria-labelledby="disModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="disModalTitle">Disabled</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3"><span class="badge text-bg-secondary">Disabled</span>
          <span class="text-body-secondary small ms-1" id="disWhat"></span></div>
        <dl class="row mb-0">
          <dt class="col-sm-4">Name</dt><dd class="col-sm-8" id="disName"></dd>
          <dt class="col-sm-4" id="disWhereT">Location</dt><dd class="col-sm-8" id="disWhere"></dd>
          <dt class="col-sm-4">Disabled on</dt><dd class="col-sm-8" id="disAt"></dd>
          <dt class="col-sm-4">Disabled by</dt><dd class="col-sm-8" id="disBy"></dd>
          <dt class="col-sm-4">Reason</dt><dd class="col-sm-8" id="disNote" style="white-space:pre-wrap"></dd>
          <dt class="col-sm-4">Old reports</dt><dd class="col-sm-8" id="disReports"></dd>
        </dl>
        <p class="small text-body-secondary mt-3 mb-0">While disabled, people cannot report problems here and it cannot be edited. Press <b>Enable</b> to turn it back on.</p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>

{{-- Details of an active building. Filled in by public/js/facilities.js (click an active row). --}}
<div class="modal fade" id="actModal" tabindex="-1" aria-labelledby="actModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="actModalTitle">Building</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3"><span class="badge text-bg-success">Active</span>
          <span class="text-body-secondary small ms-1">People can report problems here</span></div>
        <dl class="row mb-3">
          <dt class="col-sm-4">Name</dt><dd class="col-sm-8" id="actName"></dd>
          <dt class="col-sm-4" id="actFloorsT">Floors</dt><dd class="col-sm-8" id="actFloors"></dd>
          <dt class="col-sm-4" id="actRoomsT">Rooms</dt><dd class="col-sm-8" id="actRooms"></dd>
          <dt class="col-sm-4">Reports</dt><dd class="col-sm-8" id="actReports"></dd>
        </dl>
        <div class="fw-semibold small mb-1"><i class="bi bi-clock-history me-1"></i>Latest changes</div>
        <ul class="list-unstyled small mb-0" id="actChanges"></ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <a href="#" class="btn btn-primary" id="actOpen"><i class="bi bi-door-open me-1"></i><span id="actOpenText">Open floors &amp; rooms</span></a>
      </div>
    </div>
  </div>
</div>