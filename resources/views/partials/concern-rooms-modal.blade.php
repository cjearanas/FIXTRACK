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

        @include('partials.room-picker', ['p' => 'rm'])
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>