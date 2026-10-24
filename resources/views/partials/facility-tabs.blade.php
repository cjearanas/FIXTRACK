{{-- tabs shared by the Facilities pages: $active = 'buildings' | 'concerns' --}}
<ul class="nav nav-tabs mb-3">
  <li class="nav-item">
    <a class="nav-link {{ $active === 'buildings' ? 'active' : '' }}" href="{{ route('admin.facilities') }}"><i class="bi bi-buildings me-1"></i>Buildings &amp; rooms</a>
  </li>
  <li class="nav-item">
    <a class="nav-link {{ $active === 'concerns' ? 'active' : '' }}" href="{{ route('admin.concerns') }}"><i class="bi bi-tools me-1"></i>Concern types &amp; items</a>
  </li>
</ul>
