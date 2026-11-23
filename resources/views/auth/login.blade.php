<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FixTrack | Sign in</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="{{ asset('css/fixtrack.css') }}" rel="stylesheet">
</head>
<body class="login-page d-flex align-items-center justify-content-center p-3">

  <div class="card login-card shadow-lg w-100">
    <div class="card-body p-4 p-md-5">

      <div class="text-center mb-4">
        <img src="{{ asset('images/fixtrack.png') }}" alt="FIXTRACK Logo" width="64" height="64" style="object-fit:contain" onerror="this.style.display='none'">
        <h1 class="h4 fw-semibold mt-2 mb-0">FIXTRACK</h1>
        <div class="small text-body-secondary">Campus Maintenance Request and Management System</div>
      </div>

      <hr class="opacity-10 mb-3">

      @if (\App\Services\Maintenance::active())
        <div class="alert alert-warning py-2 small"><i class="bi bi-tools me-1"></i><b>Under maintenance.</b>
          {{ \App\Services\Maintenance::settings()['message'] ?: 'Only some accounts can sign in right now.' }}</div>
      @endif
      @if (session('logged_out'))
        <div class="alert alert-success py-2 small">You have been logged out.</div>
      @endif
      @if (session('login_error'))
        <div class="login-error mb-3">{{ session('login_error') }}</div>
      @endif

      <form method="post" action="{{ route('login.submit') }}" autocomplete="on">
        @csrf

        <div class="mb-3">
          <label for="email" class="login-label d-block">Email</label>
          <input type="email" id="email" name="email" class="form-control login-input" value="{{ old('email') }}"
                 placeholder="name&#64;pcu-d.edu.ph" required autocomplete="username">
        </div>

        <div class="mb-4">
          <label for="password" class="login-label d-block">Password</label>
          <div class="pw-wrap">
            <input type="password" id="password" name="password" class="form-control login-input" required autocomplete="current-password">
            <button type="button" class="pw-toggle" id="togglePw" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
          </div>
        </div>

        <button type="submit" class="btn btn-signin w-100">Sign in</button>
      </form>

    </div>
  </div>

<script>
  document.getElementById('togglePw').addEventListener('click', function () {
    var f = document.getElementById('password');
    var show = f.type === 'password';
    f.type = show ? 'text' : 'password';
    this.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
  });
</script>
</body>
</html>