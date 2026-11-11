{{-- Add / edit a building, floor or room. Filled in by public/js/facilities.js --}}
<div class="modal fade" id="facilityModal" tabindex="-1" aria-labelledby="facilityModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="{{ route('admin.facilities.save') }}" class="modal-content" autocomplete="off" enctype="multipart/form-data">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="facilityModalTitle">Add</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        @csrf
        <input type="hidden" name="kind" id="fac-kind" value="building">
        <input type="hidden" name="id" id="fac-id" value="0">
        <input type="hidden" name="parent_id" id="fac-parent" value="0">

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="fac-name" id="fac-name-label">Name</label>
          <input class="form-control" id="fac-name" name="name" maxlength="60" required>
          <textarea class="form-control" id="fac-names" name="name" rows="6" maxlength="3000" hidden disabled
                    placeholder="Room 101 (Library)&#10;Room 102 (Office)&#10;Male Comfort Room"></textarea>
          <div class="form-text" id="fac-name-help"></div>
        </div>

        <div id="fac-areas-box" class="mb-3" hidden>
          <label class="form-label small fw-semibold" for="fac-areas">Areas (optional, one per line)</label>
          <textarea class="form-control" id="fac-areas" name="areas" rows="4" maxlength="2000" disabled
                    placeholder="Court 1&#10;Court 2&#10;Bleachers"></textarea>
          <div class="form-text">The spots people can pick when they report a problem. Leave it empty to use just the facility name.</div>
        </div>

        <div id="fac-photo-box" hidden>
          <label class="form-label small fw-semibold" for="fac-photo">Picture (optional)</label>
          <div class="d-flex align-items-center gap-3">
            <img id="fac-photo-current" src="" alt="" class="rounded" style="width:72px;height:48px;object-fit:cover" hidden>
            <div class="flex-grow-1">
              <input type="file" class="form-control" id="fac-photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
              <div class="form-text">Shown on the Report an Issue page. JPG, PNG, WebP or GIF, up to 5MB. Without one, a drawing is shown.</div>
            </div>
          </div>
          <div class="form-check mt-2" id="fac-photo-remove-box" hidden>
            <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="fac-remove-photo">
            <label class="form-check-label small" for="fac-remove-photo">Remove the current picture</label>
          </div>
        </div>

        <div class="alert alert-info small mb-0 mt-3" id="fac-room-hint" hidden>
          The items people can choose depend on the room name. For example a name with
          <b>Computer Laboratory</b> gets computer items, <b>Comfort Room</b> gets plumbing items,
          and names like <b>Office</b>, <b>Library</b>, <b>Clinic</b> or <b>Faculty Room</b> get office items.
        </div>
        <div class="alert alert-warning small mb-0 mt-3" id="fac-rename-hint" hidden>
          Renaming also updates the old reports of this place, so the history stays correct.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>