@extends('layouts.app')

@section('title', 'My profile')

@section('content')
<div class="acct-wrap">

  @include('partials.flash')

  <div id="clientErr" class="alert alert-danger" hidden></div>
  @if (count($errorsList))
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif

  {{-- top card: picture, name, role --}}
  <div class="acct-hero p-4 mb-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <div class="position-relative">
        <div class="acct-avatar">
          @if ($me->avatarUrl())
            <img src="{{ $me->avatarUrl() }}" alt="Profile picture">
          @else
            <span class="fs-2 fw-semibold">{{ $me->initials() }}</span>
          @endif
        </div>
        <form id="avatarForm" method="post" action="{{ route('account.avatar') }}" enctype="multipart/form-data">
          @csrf
          <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
          <label for="avatarInput" class="acct-pencil" title="Change picture"><i class="bi bi-pencil-fill"></i></label>
        </form>
      </div>
      <div>
        <p class="acct-name">{{ $me->fullName() }}</p>
        <span class="acct-chip">{{ $me->roleLabel() }}@if ($me->isStaff() && $me->department) · {{ $me->department }}@endif</span>
        @if ($me->avatar)
          <form method="post" action="{{ route('account.avatar.remove') }}" class="d-inline ms-2"
                data-confirm="Your profile picture will be removed." data-confirm-yes="Yes, remove it">
            @csrf
            <button class="btn btn-link btn-sm text-white-50 p-0">Remove picture</button>
          </form>
        @endif
      </div>
    </div>
    @unless ($me->isAdmin())
      <div class="acct-stats row text-center mt-4 pt-3 g-0">
        <div class="col"><div class="num">{{ $stats['total'] }}</div><div class="lbl">Reports</div></div>
        <div class="col"><div class="num">{{ $stats['progress'] }}</div><div class="lbl">In progress</div></div>
        <div class="col"><div class="num">{{ $stats['resolved'] }}</div><div class="lbl">Resolved</div></div>
      </div>
    @endunless
  </div>

  <div class="card acct-card">
    <ul class="nav nav-fill acct-tabs">
      <li class="nav-item"><a class="nav-link {{ $tab === 'profile' ? 'active' : '' }}" href="{{ route('account') }}"><i class="bi bi-person me-1"></i>Profile</a></li>
      <li class="nav-item"><a class="nav-link {{ $tab === 'password' ? 'active' : '' }}" href="{{ route('account', ['tab' => 'password']) }}"><i class="bi bi-lock me-1"></i>Password</a></li>
    </ul>

    @if ($tab === 'profile')
      <div class="p-4">
        <div class="row g-3">
          <div class="col-md-6"><div class="acct-label">Name</div>{{ $me->fullName() }}</div>
          <div class="col-md-6"><div class="acct-label">Email</div>{{ $me->email }}</div>
          <div class="col-md-6"><div class="acct-label">{{ $me->isStaff() ? 'Staff ID' : 'User ID' }}</div>{{ $me->school_id ?: '—' }}</div>
          <div class="col-md-6"><div class="acct-label">Contact number</div>{{ $me->contact ?: '—' }}</div>
          @if ($me->isStaff() || $me->isAdmin())
            <div class="col-md-6"><div class="acct-label">Department</div>{{ $me->department ?: '—' }}</div>
          @endif
          @if (!$me->canChooseRole())
            <div class="col-md-6"><div class="acct-label">Role</div>{{ $me->roleLabel() }}</div>
          @endif
        </div>

        @if ($me->canChooseRole())
          <hr>
          <form method="post" action="{{ route('account.role') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-sm-6 col-md-5">
              <label for="role" class="acct-label mb-1">Role</label>
              <select id="role" name="role" class="form-select">
                @foreach (\App\Support\Fx::ROLES_USER as $r)
                  <option value="{{ $r }}" @selected($me->role === $r)>{{ \App\Support\Fx::ROLE_LABELS[$r] ?? $r }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-auto"><button class="btn btn-navy">Save role</button></div>
          </form>
        @endif
        <div class="form-text mt-3">Your name, email and ID are set by the ICTC office. Tap the pencil on your picture to change it.</div>
      </div>
    @else
      <div class="p-4">
        <form method="post" action="{{ route('account.password') }}" autocomplete="off"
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
    @endif
  </div>
</div>
@endsection

@push('scripts')
  <script src="{{ asset('js/account.js') }}"></script>
@endpush