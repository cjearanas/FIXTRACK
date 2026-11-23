@extends('layouts.app')

@section('title', 'Change password')

@section('content')
<div class="acct-wrap">

  @include('partials.flash')

  @if (count($errorsList))
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach ($errorsList as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card acct-card" style="max-width:560px;margin:0 auto">
    <div class="card-header bg-dark text-white py-3 fw-semibold"><i class="bi bi-lock-fill me-2"></i>Change password</div>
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
  </div>
</div>
@endsection

@push('scripts')
  <script src="{{ asset('js/account.js') }}"></script>
@endpush