@php
    $me = auth()->user();

    $nav = [
        'dashboard' => ['href' => route('dashboard'), 'icon' => 'bi-house-door', 'label' => 'Dashboard', 'active' => request()->routeIs('dashboard')],
    ];
    if ($me->isAdmin()) {
        $nav['log']       = ['href' => route('log'), 'icon' => 'bi-clipboard-check', 'label' => 'Maintenance Log', 'active' => request()->routeIs('log')];
        if ($me->canManageAccounts()) {                      // the GSO admin does not manage accounts
            $nav['acc-user']  = ['href' => route('admin.accounts', ['type' => 'user']), 'icon' => 'bi-person-fill', 'label' => 'User',
                                 'active' => request()->routeIs('admin.accounts') && request()->route('type') === 'user'];
            $nav['acc-staff'] = ['href' => route('admin.accounts', ['type' => 'staff']), 'icon' => 'bi-person-gear', 'label' => 'Maintenance Staff',
                                 'active' => request()->routeIs('admin.accounts') && request()->route('type') === 'staff'];
        }
        $nav['facilities'] = ['href' => route('admin.facilities'), 'icon' => 'bi-buildings', 'label' => 'Facilities', 'active' => (request()->routeIs('admin.facilities*') || request()->routeIs('admin.concerns*'))];   // both admins
    } elseif ($me->isStaff()) {
        $nav['log']      = ['href' => route('log'), 'icon' => 'bi-clipboard-check', 'label' => 'Maintenance Log',
                            'active' => request()->routeIs('log') && request()->query('view') !== 'assigned'];
        $nav['assigned'] = ['href' => route('log', ['view' => 'assigned']), 'icon' => 'bi-tools', 'label' => 'Assigned Task',
                            'active' => request()->routeIs('log') && request()->query('view') === 'assigned'];
    } else {
        $nav['report'] = ['href' => route('report.create'), 'icon' => 'bi-exclamation-circle', 'label' => 'Report an Issue', 'active' => request()->routeIs('report.*')];
        $nav['log']    = ['href' => route('log'), 'icon' => 'bi-clipboard-check', 'label' => 'Maintenance Log', 'active' => request()->routeIs('log')];
    }
    // the welcome tour (public/js/fx-tour.js) has a short demo for these pages; shown once per account, and again from "Repeat tutorial"
    $tourPage = $me->isAdmin() ? null : match (true) {
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('report.create') => 'report',
        request()->routeIs('log') => 'log',
        default => null,
    };
    $unread = \App\Services\Notifier::unread((int) $me->id);
    $avatar = $me->avatarUrl();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>FixTrack | @yield('title', 'FixTrack')</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="{{ asset('css/fixtrack.css') }}?v={{ @filemtime(public_path('css/fixtrack.css')) }}" rel="stylesheet">
  @stack('head')
</head>

<body>
<div class="container-fluid p-0">
  <div class="row g-0 min-vh-100">

    <!-- ================= SIDEBAR (desktop / tablet) ================= -->
    <aside class="d-none d-md-flex col-md-3 col-xl-2 bg-dark text-white flex-column">

      <div class="p-3 border-bottom border-secondary">
        <a href="{{ route('dashboard') }}" class="text-decoration-none text-white d-flex align-items-center justify-content-center">
          <img src="{{ asset('images/fixtrack.png') }}" alt="FIXTRACK Logo" class="fixtrack-logo me-2" onerror="this.style.display='none'">
          <span class="fw-bold fs-5">FIXTRACK</span>
        </a>
      </div>

      @include('partials.nav', ['nav' => $nav])

    </aside>

    <!-- ================= CONTENT ================= -->
    <div class="col-12 col-md-9 col-xl-10 d-flex flex-column">

      <header class="bg-dark text-white px-3 px-md-4 py-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
          <!-- Hamburger: opens the menu on small screens -->
          <button type="button" class="btn btn-link text-white p-0 me-3 lh-1 d-md-none" data-bs-toggle="offcanvas"
                  data-bs-target="#mobileNav" aria-controls="mobileNav" aria-label="Open menu">
            <i class="bi bi-list fs-2"></i>
          </button>
          <strong>@yield('title')</strong>
        </div>

        <div class="d-flex align-items-center gap-3">

          <!-- Notification bell -->
          <div class="dropdown" id="notifWrap">
            <button type="button" class="btn btn-link text-white p-0 position-relative lh-1" id="notifBtn"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications" aria-expanded="false">
              <i class="bi bi-bell fs-5"></i>
              <span id="notifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                    style="font-size:.65rem" {{ $unread ? '' : 'hidden' }}>{{ $unread > 99 ? '99+' : $unread }}</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width:350px;max-width:92vw">
              <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <strong class="small">Notifications</strong>
                <button type="button" id="notifReadAll" class="btn btn-link btn-sm p-0 text-decoration-none">Mark all as read</button>
              </div>
              <div id="notifList" style="max-height:380px;overflow-y:auto">
                <div class="text-center text-body-secondary small py-4">Loading...</div>
              </div>
            </div>
          </div>

          <div class="dropdown">
            <a href="#" class="text-white text-decoration-none dropdown-toggle" id="acctMenu" data-bs-toggle="dropdown">
              @if ($avatar)
                <img src="{{ $avatar }}" alt="" class="rounded-circle me-2 align-middle" style="width:30px;height:30px;object-fit:cover">
              @else
                <i class="bi bi-person-circle fs-5 me-2 align-middle"></i>
              @endif
              <span class="d-none d-sm-inline">{{ $me->fullName() }}</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="{{ route('account') }}"><i class="bi bi-person-vcard me-1"></i>My profile</a></li>
              <li><a class="dropdown-item" href="{{ route('account', ['tab' => 'password']) }}"><i class="bi bi-key me-1"></i>Change password</a></li>
              @if ($me->canManageAccounts())
                <li><a class="dropdown-item" href="{{ route('admin.maintenance') }}"><i class="bi bi-tools me-1"></i>Maintenance mode @if (\App\Services\Maintenance::active()) <span class="badge text-bg-warning ms-1">ON</span>@endif</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.backup') }}"><i class="bi bi-database me-1"></i>Data backup and restore</a></li>
              @endif
              @unless ($me->isAdmin())
                <li><a class="dropdown-item" id="repeatTour" href="{{ route('dashboard', ['tour' => 1]) }}"><i class="bi bi-play-circle me-1"></i>Repeat tutorial</a></li>
              @endunless
              <li>
                <form method="post" action="{{ route('logout') }}">
                  @csrf
                  <button type="submit" class="dropdown-item">Log out</button>
                </form>
              </li>
            </ul>
          </div>

        </div>
      </header>

      <main class="flex-grow-1 bg-body-secondary p-3 p-md-4">

        @if (\App\Services\Maintenance::active())
          <div class="alert alert-warning py-2 small d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-tools me-1"></i><b>Maintenance mode is ON.</b>
              @if ($me->canManageAccounts()) Blocked: {{ implode(', ', \App\Services\Maintenance::blockedNames()) ?: 'nobody' }}.
              @else Your account can still use FixTrack. @endif</span>
            @if ($me->canManageAccounts())<a href="{{ route('admin.maintenance') }}" class="btn btn-sm btn-dark">Manage</a>@endif
          </div>
        @endif

        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item active">@yield('title')</li>
          </ol>
        </nav>

        @yield('content')

      </main>

      <!-- ================= FOOTER ================= -->
      <footer class="fixtrack-footer">
        <a href="{{ route('dashboard') }}" class="text-decoration-none text-white d-flex align-items-center justify-content-center">
          <img src="{{ asset('images/fixtrack.png') }}" alt="FIXTRACK Logo" class="footer-logo me-2" onerror="this.style.display='none'">
          <span class="fw-bold">FIXTRACK</span>
        </a>
        <div class="small text-white-50">Campus Maintenance Request and Management System</div>
      </footer>

    </div>
  </div>
</div>

<!-- ================= MENU (small screens) ================= -->
<div class="offcanvas offcanvas-start bg-dark text-white d-md-none" tabindex="-1" id="mobileNav" aria-labelledby="mobileNavLabel" style="max-width:80vw">
  <div class="offcanvas-header border-bottom border-secondary">
    <a href="{{ route('dashboard') }}" id="mobileNavLabel" class="text-decoration-none text-white d-flex align-items-center">
      <img src="{{ asset('images/fixtrack.png') }}" alt="FIXTRACK Logo" class="fixtrack-logo me-2" onerror="this.style.display='none'">
      <span class="fw-bold fs-5">FIXTRACK</span>
    </a>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
  </div>
  <div class="offcanvas-body p-0">
    @include('partials.nav', ['nav' => $nav])
  </div>
</div>

@yield('modals')

<script>
  window.FX = {
    csrf: @json(csrf_token()),
    urls: {
      notifJson: @json(route('notifications.json')),
      notifGo: @json(url('/notifications/go') . '/'),
      notifReadAll: @json(route('notifications.readall')),
      uploads: @json(asset('uploads') . '/')
    },
    uploadMaxMb: {{ \App\Support\Fx::uploadMaxMb() }},
    pollMs: {{ max(5, (int) config('fixtrack.notif_poll_seconds', 15)) * 1000 }}
  };
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="{{ asset('js/fx-core.js') }}?v={{ @filemtime(public_path('js/fx-core.js')) }}"></script>
@stack('scripts')
@if ($tourPage)
  <script>
    window.FX_TOUR = {
      role: @json($me->isStaff() ? 'staff' : 'user'),
      page: @json($tourPage),
      auto: @json(! \App\Services\TutorialState::seen($me, $tourPage)),
      replay: @json(request()->query('tour') === '1'),
      doneUrl: @json(route('tutorial.done')),
      csrf: @json(csrf_token())
    };
  </script>
  <script src="{{ asset('js/fx-tour.js') }}?v={{ @filemtime(public_path('js/fx-tour.js')) }}"></script>
@endif
</body>
</html>