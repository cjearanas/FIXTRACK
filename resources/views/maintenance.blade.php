<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixTrack | Under maintenance</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="{{ asset('css/fixtrack.css') }}" rel="stylesheet">
  @php
      $s    = \App\Services\Maintenance::settings();
      $ends = \App\Services\Maintenance::endsAt();
  @endphp
</head>
<body class="login-page d-flex align-items-center justify-content-center p-3">

  <div class="card login-card shadow-lg w-100 text-center" style="max-width:520px">
    <div class="card-body p-4 p-md-5">
      <img src="{{ asset('images/fixtrack.png') }}" alt="FIXTRACK Logo" width="64" height="64" style="object-fit:contain" onerror="this.style.display='none'">
      <div class="display-4 text-warning mt-2"><i class="bi bi-tools"></i></div>
      <h1 class="h4 fw-semibold mt-2">We&rsquo;ll be back soon</h1>
      <p class="text-body-secondary mb-3">
        {{ $s['message'] !== '' ? $s['message'] : 'FixTrack is under maintenance right now. Thank you for your patience.' }}
      </p>

      @if ($ends)
        <div class="alert alert-light border small">
          Expected back: <b>{{ $ends->format('F j, Y g:i A') }}</b>
          <div class="fs-5 fw-semibold mt-1" id="mtCountdown" data-end="{{ $ends->timestamp * 1000 }}"></div>
        </div>
      @endif

      @if ($preview)
        <div class="alert alert-info small">This is a preview. This is what people who are not allowed in will see.</div>
        <a href="{{ route('admin.maintenance') }}" class="btn btn-outline-dark btn-sm">&larr; Back to maintenance settings</a>
      @else
        <div class="d-flex gap-2 justify-content-center">
          <a href="{{ url()->current() }}" class="btn btn-dark btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Check again</a>
          @auth
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-outline-secondary btn-sm">Log out</button></form>
          @endauth
        </div>
      @endif
    </div>
  </div>

  <script>
    (function () {
      var el = document.getElementById('mtCountdown');
      var preview = {{ $preview ? 'true' : 'false' }};
      function pad(n) { return (n < 10 ? '0' : '') + n; }
      function tick() {
        if (!el) return;
        var left = Math.max(0, Math.floor((+el.getAttribute('data-end') - Date.now()) / 1000));
        var h = Math.floor(left / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
        el.textContent = left ? (h ? h + ':' : '') + pad(m) + ':' + pad(s) : 'Almost ready...';
        if (!left && !preview) { setTimeout(function () { location.reload(); }, 2000); }
      }
      tick(); setInterval(tick, 1000);
      if (!preview) { setTimeout(function () { location.reload(); }, 30000); }   // look again every 30 seconds
    })();
  </script>
</body>
</html>
