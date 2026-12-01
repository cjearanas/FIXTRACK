@extends('layouts.app')

@section('title', $cfg['title'])

@section('content')

  @include('partials.flash')

  @if ($importResult)
    <div class="alert alert-{{ $importResult['created'] ? 'success' : 'warning' }} mb-3" role="alert">
      <div class="fw-semibold mb-1"><i class="bi bi-file-earmark-check me-1"></i>
        {{ $importResult['created'] }} of {{ $importResult['total'] }} accounts created{{ count($importResult['skipped']) ? ', ' . count($importResult['skipped']) . ' skipped' : '' }}.
      </div>
      @if ($importResult['token'])
        <p class="small mb-2">Some rows had no password, so FixTrack made one for each. Download the list now and hand it out. <strong>It can only be downloaded once.</strong></p>
        <a class="btn btn-sm btn-success mb-2" href="{{ route('admin.accounts.passwords', ['type' => $type, 'token' => $importResult['token']]) }}">
          <i class="bi bi-download me-1"></i>Download the passwords
        </a>
      @endif
      @if (count($importResult['skipped']))
        <div class="small fw-semibold mt-1">Skipped rows (fix them in the file and import again):</div>
        <ul class="small mb-0 ps-3">
          @foreach (array_slice($importResult['skipped'], 0, 50) as $sk)
            <li>Row {{ $sk['row'] }} ({{ $sk['who'] }}): {{ $sk['why'] }}</li>
          @endforeach
          @if (count($importResult['skipped']) > 50)<li>and {{ count($importResult['skipped']) - 50 }} more.</li>@endif
        </ul>
      @endif
    </div>
  @endif

  <div class="card">
    <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-semibold">{{ $cfg['title'] }} <span class="badge text-bg-secondary ms-1">{{ $accounts->count() }}</span></span>

      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-light btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#importModal">
          <i class="bi bi-file-earmark-arrow-up me-1"></i>Import accounts
        </button>
        <button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#accountModal">
          <i class="bi bi-plus-lg me-1"></i>Add account
        </button>
      </div>
    </div>

    <div class="card-body fx-dt">
      @php $heads = '<th>ID</th><th>Name</th><th>Email</th>' . ($type === 'staff' ? '<th>Department</th><th>Role</th><th>Jobs</th>' : '<th>Role</th>') . '<th>Status</th><th class="text-end">Actions</th>'; @endphp
      <table class="table table-striped table-hover align-middle w-100" id="acctTable" data-noun="accounts">
        <thead>
          <tr>{!! $heads !!}</tr>
        </thead>
        <tbody>
          @foreach ($accounts as $a)
            <tr>
              <td class="text-nowrap">{{ $a->school_id }}</td>
              <td class="text-nowrap">
                @if ($a->avatar)
                  <img src="{{ $a->avatarUrl() }}" alt="" class="rounded-circle me-2 align-middle" style="width:28px;height:28px;object-fit:cover">
                @else
                  <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-secondary-subtle text-secondary-emphasis me-2 align-middle fw-semibold"
                        style="width:28px;height:28px;font-size:.7rem">{{ $a->initials() }}</span>
                @endif{{ $a->fullName() }}
              </td>
              <td>{{ $a->email }}</td>
              @if ($type === 'staff')
                <td>{{ $a->department }}</td>
                <td>{{ $a->role }}</td>
                @php $n = $jobs[$a->id] ?? 0; @endphp
                <td><span class="badge text-bg-{{ $n >= \App\Support\Fx::MAX_ACTIVE_JOBS ? 'danger' : 'secondary' }}">{{ $n }}/{{ \App\Support\Fx::MAX_ACTIVE_JOBS }}</span></td>
              @else
                <td>{{ \App\Support\Fx::ROLE_LABELS[$a->role] ?? $a->role }}</td>
              @endif
              <td>
                <span class="badge text-bg-{{ $a->active ? 'success' : 'secondary' }}">{{ $a->active ? 'Active' : 'Disabled' }}</span>
              </td>
              <td class="text-end text-nowrap">
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                        data-bs-target="#accountModal" data-id="{{ $a->id }}">
                  <i class="bi bi-pencil-square"></i> Edit
                </button>
                <form method="post" action="{{ route('admin.accounts.toggle', ['type' => $type, 'id' => $a->id]) }}" class="d-inline"
                      data-confirm="{{ $a->active ? 'This account will not be able to log in until it is enabled again.' : 'This account will be able to log in again.' }}"
                      data-confirm-yes="{{ $a->active ? 'Yes, disable it' : 'Yes, enable it' }}">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-{{ $a->active ? 'danger' : 'success' }}">
                    <i class="bi bi-{{ $a->active ? 'slash-circle' : 'check-circle' }}"></i> {{ $a->active ? 'Disable' : 'Enable' }}
                  </button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr>{!! $heads !!}</tr>
        </tfoot>
      </table>
    </div>
  </div>

@endsection

@section('modals')
  <!-- ============ Import accounts modal ============ -->
  <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" action="{{ route('admin.accounts.import', ['type' => $type]) }}" class="modal-content" enctype="multipart/form-data"
            data-confirm="Create the accounts in this file? Rows with a problem are skipped and listed, and nothing is changed for accounts that already exist."
            data-confirm-title="Import accounts?" data-confirm-yes="Yes, import">
        @csrf
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title" id="importModalTitle">Import {{ strtolower($cfg['title']) }} accounts from a file</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <ol class="small ps-3">
            <li class="mb-1">Download the Excel template. Its columns already fit.</li>
            <li class="mb-1">Fill in one account per row (up to {{ \App\Services\AccountImport::MAX_ROWS }}). Leave <em>password</em> empty and the password becomes the last name with a capital first letter (for example <strong>Santos</strong>).</li>
            <li class="mb-1">Save it and choose the file below. Excel (.xlsx) or .csv both work.</li>
          </ol>
          <a class="btn btn-outline-primary btn-sm mb-3" href="{{ route('admin.accounts.template', ['type' => $type]) }}">
            <i class="bi bi-download me-1"></i>Download the template
          </a>
          <div class="small text-body-secondary mb-3">
            Columns: {{ implode(', ', \App\Services\AccountImport::headers($type)) }}.
            @if ($type === 'staff') The department must be ICTC or GSO. @endif
          </div>
          <label class="form-label small fw-semibold" for="import-csv">Filled-in file</label>
          <input type="file" class="form-control" id="import-csv" name="csv" accept=".xlsx,.csv" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Import accounts</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ============ Add / Edit modal ============ -->
  <div class="modal fade" id="accountModal" tabindex="-1" aria-labelledby="accountModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <form method="post" action="{{ route('admin.accounts.save', ['type' => $type]) }}" class="modal-content" autocomplete="off" enctype="multipart/form-data">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title" id="accountModalTitle">Add account</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          @csrf
          <input type="hidden" name="id" id="f-id" value="0">

          {{-- What is wrong with the account (shown here, inside the popup, so the admin sees it right away) --}}
          <div id="f-errors" class="alert alert-danger small" role="alert" @if (!count($errorsList)) hidden @endif>
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>The account was not saved. Please fix this:</div>
            <ul class="mb-0 ps-3" id="f-errors-list">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
          </div>

          <div class="row g-3">
            <div class="col-md-5"><label class="form-label small fw-semibold" for="f-last_name">Last name</label>
              <input class="form-control" id="f-last_name" name="last_name" maxlength="50" required></div>
            <div class="col-md-5"><label class="form-label small fw-semibold" for="f-first_name">First name</label>
              <input class="form-control" id="f-first_name" name="first_name" maxlength="50" required></div>
            <div class="col-md-2"><label class="form-label small fw-semibold" for="f-mi">M.I.</label>
              <input class="form-control" id="f-mi" name="mi" maxlength="1"></div>

            <div class="col-md-6"><label class="form-label small fw-semibold" for="f-email">Email address</label>
              <input type="email" class="form-control" id="f-email" name="email" maxlength="120" placeholder="name@pcu.edu.ph" pattern=".+@[pP][cC][uU]\.[eE][dD][uU]\.[pP][hH]" title="Use a school email ending in @pcu.edu.ph" required></div>
            <div class="col-md-3"><label class="form-label small fw-semibold" for="f-school_id">{{ $type === 'staff' ? 'Staff ID' : 'User ID' }}</label>
              <input class="form-control" id="f-school_id" name="school_id" maxlength="30" required></div>
            <div class="col-md-3"><label class="form-label small fw-semibold" for="f-contact">Contact number</label>
              <input class="form-control" id="f-contact" name="contact" maxlength="20"></div>

            @if ($type === 'staff')
              <div class="col-md-6"><label class="form-label small fw-semibold" for="f-department">Department</label>
                <select class="form-select" id="f-department" name="department" required>
                  <option value="" disabled selected>Select</option>
                  @foreach ($cfg['departments'] as $d)<option>{{ $d }}</option>@endforeach
                </select></div>
              <div class="col-md-6"><label class="form-label small fw-semibold" for="f-role">Role</label>
                <select class="form-select" id="f-role" name="role" required>
                  @foreach ($cfg['roles'] as $r)<option>{{ $r }}</option>@endforeach
                </select></div>
              <div class="col-12 form-text mt-1">ICTC handles technology concerns, GSO handles the rest.</div>
            @else
              <div class="col-md-6"><label class="form-label small fw-semibold" for="f-role">Role</label>
                <select class="form-select" id="f-role" name="role" required>
                  @foreach ($cfg['roles'] as $r)<option value="{{ $r }}">{{ \App\Support\Fx::ROLE_LABELS[$r] ?? $r }}</option>@endforeach
                </select></div>
            @endif
            <div class="col-12">
              <label class="form-label small fw-semibold" for="f-avatar">Profile picture</label>
              <div class="d-flex align-items-center gap-3">
                <img id="f-avatar-current" src="" alt="" class="rounded-circle" style="width:48px;height:48px;object-fit:cover" hidden>
                <div class="flex-grow-1">
                  <input type="file" class="form-control" id="f-avatar" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                  <div class="form-text">JPG, PNG, WebP or GIF, up to 5MB. Users and maintenance staff cannot change their own picture, only you can.</div>
                  <div class="form-check mt-1" id="f-avatar-remove-box" hidden>
                    <input class="form-check-input" type="checkbox" id="f-remove_avatar" name="remove_avatar" value="1">
                    <label class="form-check-label small" for="f-remove_avatar">Remove the current picture</label>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12"><label class="form-label small fw-semibold" for="f-password" id="f-password-label">Password</label>
              <div class="input-group">
                <input type="password" class="form-control" id="f-password" name="password" autocomplete="new-password">
                <button type="button" class="btn btn-outline-secondary" id="f-password-toggle" aria-label="Show or hide password">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              <div class="form-text">At least 8 characters, with a letter and a number. Share it with the person securely.</div></div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save account</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@push('head')
  <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net@2.1.8/js/dataTables.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.1.8/js/dataTables.bootstrap5.min.js"></script>
  <script src="{{ asset('js/fx-datatable.js') }}"></script>
  <script>
    window.FX_ACCOUNTS = {
      accounts: {!! json_encode($jsAccounts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_FORCE_OBJECT) !!},
      old: {!! json_encode($old, JSON_HEX_TAG | JSON_HEX_AMP) !!}
    };
  </script>
  <script src="{{ asset('js/admin-accounts.js') }}"></script>
@endpush