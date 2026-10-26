{{-- Add / edit a concern type or an item. Filled in by public/js/concerns.js --}}
<div class="modal fade" id="concernModal" tabindex="-1" aria-labelledby="concernModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form method="post" action="{{ route('admin.concerns.save') }}" class="modal-content" autocomplete="off">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="concernModalTitle">Add</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        @csrf
        <input type="hidden" name="kind" id="cn-kind" value="type">
        <input type="hidden" name="id" id="cn-id" value="0">
        <input type="hidden" name="parent_id" id="cn-parent" value="0">

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="cn-name" id="cn-name-label">Name</label>
          <input class="form-control" id="cn-name" name="name" maxlength="40" required>
          <textarea class="form-control" id="cn-names" name="name" rows="5" maxlength="2000" hidden disabled
                    placeholder="Projector&#10;Water dispenser"></textarea>
          <div class="form-text" id="cn-name-help"></div>
        </div>

        <div class="mb-3" id="cn-dept-box" hidden>
          <label class="form-label small fw-semibold" for="cn-department">Who handles it?</label>
          <select class="form-select" id="cn-department" name="department">
            <option value="GSO">GSO (general services: repairs, cleaning, furniture)</option>
            <option value="ICTC">ICTC (technology: computers, network, devices)</option>
          </select>
          <div class="form-text" id="cn-dept-help">Reports of this type go to this department's administrator and staff.</div>
        </div>

        <div id="cn-item-rooms" hidden>
          <label class="form-label small fw-semibold">Rooms for this item</label>
          @include('partials.room-picker', ['p' => 'ip', 'allLabel' => 'All rooms that offer this concern type'])
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>