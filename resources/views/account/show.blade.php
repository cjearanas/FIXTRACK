@extends('layouts.app')

@section('title', 'Account')

@section('content')
<div class="acct-wrap">

  @include('partials.flash')

  @if (count($errorsList))
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif
  <div id="clientErr" class="alert alert-danger" hidden></div>

  <!-- ============ Profile header ============ -->
  <div class="acct-hero mb-3">
    <div class="p-4 d-flex flex-wrap align-items-center gap-3">

      <div class="text-center">
        <form method="post" action="{{ route('account.avatar') }}" enctype="multipart/form-data" id="avatarForm" class="position-relative d-inline-block">
          @csrf
          <div class="acct-avatar">
            @if ($me->avatar)
              <img src="{{ $me->avatarUrl() }}" alt="Profile picture">
            @else
              {{ $me->initials() }}
            @endif
          </div>
          @if ($me->canChangeOwnPicture())
            <label for="avatarInput" class="acct-pencil" title="Change picture"><i class="bi bi-pencil-fill"></i></label>
            <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
          @endif
        </form>

        @if ($me->avatar && $me->canChangeOwnPicture())
          <form method="post" action="{{ route('account.avatar.remove') }}" class="mt-1" data-confirm="Your profile picture will be removed." data-confirm-yes="Yes, remove it">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-white-50 p-0" style="font-size:.75rem">Remove photo</button>
          </form>
        @endif
      </div>

      <div class="flex-grow-1">
        <h2 class="acct-name">{{ $me->fullName() }}</h2>
        <div class="small text-white-50 mb-2">{{ $me->email }}</div>
        <span class="acct-chip">{{ $me->role }}</span>
        <span class="small text-white-50 ms-2">{{ $me->school_id }}</span>
      </div>

      <div class="text-md-end">
        <div class="small text-white-50">Department</div>
        <div class="fw-semibold">{{ $me->department }}</div>
      </div>
    </div>

    <div class="acct-stats row g-0 text-center">
      <div class="col py-3"><div class="num">{{ $stats['total'] }}</div><div class="lbl">{{ $me->isAdmin() ? 'Total Reports' : 'Reports Filed' }}</div></div>
      <div class="col py-3"><div class="num">{{ $stats['progress'] }}</div><div class="lbl">In Progress</div></div>
      <div class="col py-3"><div class="num">{{ $stats['resolved'] }}</div><div class="lbl">Resolved</div></div>
    </div>
  </div>

  <!-- ============ Tabs ============ -->
  <div class="card acct-card">

    <ul class="nav nav-fill acct-tabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link {{ $tab === 'profile' ? 'active' : '' }}" data-bs-toggle="tab"
                data-bs-target="#tab-profile" type="button" role="tab">
          <i class="bi bi-person-fill me-1"></i> Profile
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link {{ $tab === 'password' ? 'active' : '' }}" data-bs-toggle="tab"
                data-bs-target="#tab-password" type="button" role="tab">
          <i class="bi bi-lock-fill me-1"></i> Password
        </button>
      </li>
    </ul>

    <div class="tab-content p-4">

      <!-- Profile: read-only -->
      <div class="tab-pane fade {{ $tab === 'profile' ? 'show active' : '' }}" id="tab-profile" role="tabpanel">

        <div class="alert alert-light border d-flex align-items-start gap-2 small">
          <i class="bi bi-lock-fill mt-1"></i>
          <div>These details are set by the school and can't be edited here. To correct them, contact the administrator.
          You can still change your <strong>profile picture</strong> and <strong>password</strong>.</div>
        </div>

        <fieldset disabled>
          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <div class="acct-label mb-1">Last name</div>
              <input class="form-control" value="{{ $me->last_name }}">
            </div>
            <div class="col-md-5">
              <div class="acct-label mb-1">First name</div>
              <input class="form-control" value="{{ $me->first_name }}">
            </div>
            <div class="col-md-2">
              <div class="acct-label mb-1">M.I.</div>
              <input class="form-control" value="{{ $me->mi }}">
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="acct-label mb-1">Email address</div>
              <input class="form-control" value="{{ $me->email }}">
            </div>
            <div class="col-md-6">
              <div class="acct-label mb-1">{{ $me->idLabel() }}</div>
              <input class="form-control" value="{{ $me->school_id }}">
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <div class="acct-label mb-1">Department</div>
              <input class="form-control" value="{{ $me->department }}">
            </div>
            <div class="col-md-6">
              <div class="acct-label mb-1">Contact number</div>
              <input class="form-control" value="{{ $me->contact }}">
            </div>
          </div>

          <div class="acct-label mb-2">Role</div>
          <div class="d-flex gap-4">
            {{-- Student / Faculty accounts show as "User"; Administrator shows as "Admin" --}}
            @php $roleGroup = $me->isAdmin() ? 'Admin' : ($me->isStaff() ? 'Staff' : 'User'); @endphp
            @foreach (['User', 'Admin', 'Staff'] as $role)
              <div class="form-check">
                <input class="form-check-input" type="radio" {{ $roleGroup === $role ? 'checked' : '' }}>
                <label class="form-check-label">{{ $role }}</label>
              </div>
            @endforeach
          </div>
        </fieldset>
      </div>

      <!-- Password -->
      <div class="tab-pane fade {{ $tab === 'password' ? 'show active' : '' }}" id="tab-password" role="tabpanel">
        <form method="post" action="{{ route('account.password') }}" style="max-width:460px" autocomplete="off"
              data-confirm="Your password will be changed." data-confirm-yes="Yes, change it">
          @csrf

          @foreach (['current_password' => 'Current password', 'new_password' => 'New password', 'confirm_password' => 'Confirm new password'] as $name => $label)
            <div class="mb-3">
              <label for="{{ $name }}" class="acct-label mb-1">{{ $label }}</label>
              <div class="input-group">
                <input type="password" id="{{ $name }}" name="{{ $name }}" class="form-control" required
                       autocomplete="{{ $name === 'current_password' ? 'current-password' : 'new-password' }}">
                <button type="button" class="btn btn-outline-secondary toggle-pw" data-target="{{ $name }}"
                        aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
              </div>
            </div>
          @endforeach

          <div class="form-text mb-3">At least 8 characters, with a letter and a number.</div>
          <button type="submit" class="btn btn-navy">Change password</button>
        </form>
      </div>

    </div>
  </div>
</div>
@endsection

@push('scripts')
  <script src="{{ asset('js/account.js') }}"></script>
@endpush