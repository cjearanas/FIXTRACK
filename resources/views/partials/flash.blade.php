@if (session('flash'))
  <div class="alert alert-{{ session('flash')['type'] }} alert-dismissible fade show" role="alert">
    {{ session('flash')['msg'] }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif
