@extends('layouts.app')

@section('title', 'Maintenance mode')

@section('content')

  @include('partials.flash')

  @php $roles = \App\Services\Maintenance::ROLES; @endphp

  <div class="card" style="max-width:760px">
    <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
      <span class="fw-semibold"><i class="bi bi-tools me-2"></i>Maintenance mode</span>
      @if ($active)<span class="badge text-bg-warning">ON</span>@else<span class="badge text-bg-secondary">OFF</span>@endif
    </div>
    <div class="card-body">

      @if ($active)
        <div class="alert alert-warning small">
          Maintenance mode is <b>ON</b>@if ($s['by']) (turned on by {{ $s['by'] }}@if ($s['since']) on {{ \Carbon\Carbon::parse($s['since'])->format('M j, Y g:i A') }}@endif)@endif.
          Blocked now: <b>{{ implode(', ', \App\Services\Maintenance::blockedNames()) ?: 'nobody' }}</b>.
        </div>
      @endif

      <form method="post" action="{{ route('admin.maintenance.save') }}"
            data-confirm="People whose role is not allowed will see the maintenance page right away." data-confirm-yes="Yes, save it">
        @csrf

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="mtOn" name="on" value="1" {{ old('on', $s['on']) ? 'checked' : '' }}>
          <label class="form-check-label fw-semibold" for="mtOn">Maintenance mode is on</label>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="mtMsg">Message people will see</label>
          <textarea class="form-control" id="mtMsg" name="message" rows="2" maxlength="300"
                    placeholder="We are updating the system. Please come back soon.">{{ old('message', $s['message']) }}</textarea>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold" for="mtBack">Back at (optional)</label>
          <input type="datetime-local" class="form-control" id="mtBack" name="back_at" value="{{ old('back_at', $s['back_at']) }}" style="max-width:260px">
          <div class="form-text">Shown to people with a countdown. Maintenance ends by itself at this time. Leave empty to turn it off by hand.</div>
        </div>

        <div class="mb-3">
          <div class="form-label small fw-semibold">Who can still use FixTrack during maintenance</div>
          <div class="form-text mb-2">Checked = can still sign in and work. Unchecked = sees the maintenance page.</div>
          @foreach ($roles as $key => $label)
            <div class="form-check">
              @if ($key === 'ictc')
                <input class="form-check-input" type="checkbox" checked disabled id="mtR{{ $key }}">
                <label class="form-check-label" for="mtR{{ $key }}">{{ $label }} <span class="small text-body-secondary">(always allowed, so you are never locked out)</span></label>
              @else
                <input class="form-check-input" type="checkbox" name="allow[]" value="{{ $key }}" id="mtR{{ $key }}"
                       {{ in_array($key, (array) old('allow', $s['allow']), true) ? 'checked' : '' }}>
                <label class="form-check-label" for="mtR{{ $key }}">{{ $label }}</label>
              @endif
            </div>
          @endforeach
        </div>

        <div class="d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
          <a href="{{ route('admin.maintenance.preview') }}" target="_blank" class="btn btn-outline-dark"><i class="bi bi-eye me-1"></i>Preview maintenance page</a>
        </div>
      </form>
    </div>
  </div>
@endsection
