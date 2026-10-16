{{-- Banner for things waiting on the admin: staff requests and tasks marked as resolved --}}
@if (auth()->user()->isAdmin())
  @php $al = \App\Services\ReportService::adminAlerts(auth()->user()); @endphp

  @if ($al['requests'] > 0)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span><i class="bi bi-bell-fill me-2"></i><strong>{{ $al['requests'] }}</strong> maintenance staff request{{ $al['requests'] > 1 ? 's are' : ' is' }} waiting for your approval.</span>
      <a class="btn btn-sm btn-info" href="{{ route('log', ['q' => 'requested']) }}">Review</a>
    </div>
  @endif

  @if ($al['resolves'] > 0)
    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span><i class="bi bi-check2-circle me-2"></i><strong>{{ $al['resolves'] }}</strong> task{{ $al['resolves'] > 1 ? 's' : '' }} marked as resolved {{ $al['resolves'] > 1 ? 'are' : 'is' }} waiting for your confirmation.</span>
      <a class="btn btn-sm btn-success" href="{{ route('log', ['q' => 'awaiting your confirmation']) }}">Review</a>
    </div>
  @endif
@endif