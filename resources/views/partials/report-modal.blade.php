{{-- Report details popup. It is filled in by public/js/fx-core.js from the row's data-report. --}}
@php
    $me = auth()->user();
    $backPage = request()->routeIs('dashboard') ? 'dashboard' : 'log';
    $staffList = $me->isAdmin()
        ? \App\Models\User::where('role', 'Staff')->get()->sort(fn ($a, $b) => strcasecmp($a->last_name . $a->first_name, $b->last_name . $b->first_name))
        : collect();
    $max = \App\Support\Fx::MAX_ACTIVE_JOBS;
@endphp

<div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content report-modal">

      <div class="rm-header d-flex justify-content-between align-items-start">
        <div>
          <h5 id="reportModalTitle" class="mb-0">Report details</h5>
          <div id="rm-code"></div>
        </div>
        <button type="button" class="rm-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
      </div>

      <div class="rm-body">
        <div id="rm-media" class="rm-media"></div>
        <div id="rm-thumbs" class="rm-thumbs"></div>

        <dl class="rm-list mb-0">
          <dt>Concern Type</dt><dd id="rm-type"></dd>
          <div id="rm-item-wrap"><dt>Item</dt><dd id="rm-item"></dd></div>
          <dt>Location</dt><dd id="rm-location"></dd>
          <dt>Date Filed</dt><dd id="rm-filed"></dd>
          <dt>Status</dt><dd><span id="rm-status" class="rm-pill"></span></dd>
          <div id="rm-proof-view" class="mt-1" hidden><dt>Proof of work</dt><dd id="rm-proof-links" class="fw-normal d-flex flex-wrap gap-2"></dd></div>
          <div id="rm-remarks-view" class="mt-1" hidden><dt>Remarks</dt><dd id="rm-remarks-text" class="fw-normal" style="white-space:pre-line"></dd></div>
          <div id="rm-count-wrap" class="mt-1"><dt>Number of Reports</dt><dd id="rm-count"></dd></div>
          <div id="rm-desc-wrap" class="mt-1"><dt>Description</dt><dd id="rm-desc" class="fw-normal"></dd></div>
          <div id="rm-assigned-wrap" class="mt-1" hidden><dt>Assigned to</dt><dd id="rm-assigned" class="fw-normal"></dd></div>
          <div id="rm-by-wrap" class="mt-1" hidden><dt>Reported by</dt><dd id="rm-by" class="fw-normal"></dd></div>
        </dl>

        @if ($me->isAdmin() || $me->isStaff())
          <!-- Task workflow: take / approve / mark resolved -->
          <div id="rm-workflow" class="mt-3 pt-3 border-top" hidden>
            <div id="rm-wf-text" class="small fw-semibold mb-2"></div>
            <div id="rm-proof-wrap" class="mb-2" hidden>
              <label for="rm-remarks" class="small fw-semibold mb-1">Remarks <span class="text-danger">*</span></label>
              <textarea id="rm-remarks" name="remarks" form="rm-action-form" rows="2" maxlength="1000"
                        class="form-control form-control-sm mb-2" placeholder="What was done to fix the problem?"></textarea>
              <label for="rm-proof" class="small fw-semibold mb-1">Photo or video of the finished work <span class="text-danger">*</span></label>
              <input type="file" id="rm-proof" name="proof[]" form="rm-action-form" class="form-control form-control-sm"
                     accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime" multiple>
              <div class="form-text">Images or videos only, up to 50MB each.</div>
            </div>
            <div id="rm-wf-buttons" class="d-flex flex-wrap gap-2"></div>
          </div>
          <form method="post" action="{{ route('task.action') }}" id="rm-action-form" enctype="multipart/form-data" hidden>
            @csrf
            <input type="hidden" name="back" value="{{ $backPage }}">
            <input type="hidden" name="code" id="rm-act-code">
            <input type="hidden" name="action" id="rm-act-action">
          </form>

          @if ($me->isAdmin())
            <form method="post" action="{{ route('task.status') }}" class="mt-3 pt-3 border-top" id="rm-manage" hidden>
              @csrf
              <input type="hidden" name="back" value="{{ $backPage }}">
              <input type="hidden" name="code" id="rm-code-input">

              <label for="rm-assign-select" class="small fw-semibold mb-1">Assign to maintenance staff <span id="rm-dept" class="text-body-secondary fw-normal"></span></label>
              <select name="assigned_to" id="rm-assign-select" class="form-select form-select-sm mb-2" data-max="{{ $max }}">
                <option value="">Unassigned</option>
                @foreach ($staffList as $st)
                  @php $jobs = \App\Services\ReportService::activeJobs((int) $st->id); @endphp
                  <option value="{{ $st->id }}" data-jobs="{{ $jobs }}" data-dept="{{ $st->department }}" data-active="{{ $st->active ? 1 : 0 }}"
                          data-name="{{ $st->fullName() }}" data-initials="{{ $st->initials() }}" data-avatar="{{ $st->avatarUrl() }}" {{ $st->active ? '' : 'disabled' }}>
                    {{ $st->fullName() }} ({{ $jobs }}/{{ $max }} jobs{{ $jobs >= $max ? ', full' : '' }}){{ $st->active ? '' : ' (disabled)' }}
                  </option>
                @endforeach
              </select>

              {{-- Staff picker with profile pictures (public/js/fx-core.js builds it from the select above; the select stays as the real field) --}}
              <div id="rm-assign-picker" class="mb-2" hidden>
                <button type="button" id="rm-pick-btn" class="form-select form-select-sm text-start d-flex align-items-center gap-2" aria-haspopup="listbox" aria-expanded="false"></button>
                <div id="rm-pick-list" class="rm-pick-list" role="listbox" hidden></div>
              </div>

              <input type="hidden" name="status" id="rm-status-input" value="">
              <button type="button" id="rm-save" class="btn btn-sm text-white w-100" style="background:#012a5e"></button>
              <div id="rm-wait-note" class="small text-body-secondary" hidden></div>
            </form>
          @endif
        @endif
      </div>

    </div>
  </div>
</div>

<!-- Click-to-enlarge viewer for report photos and videos -->
<div id="fxLightbox" role="dialog" aria-label="Enlarged photo or video">
  <button type="button" class="lb-close" aria-label="Close">&times;</button>
  <button type="button" class="lb-nav lb-prev" aria-label="Previous" hidden>&#8249;</button>
  <div id="fxLightboxBody"></div>
  <button type="button" class="lb-nav lb-next" aria-label="Next" hidden>&#8250;</button>
  <div class="lb-count" id="fxLbCount" hidden></div>
</div>