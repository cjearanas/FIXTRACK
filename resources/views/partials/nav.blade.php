{{-- Sidebar links. Used by the desktop sidebar and by the slide-in menu on small screens. --}}
<nav class="nav flex-column mt-2">
  @foreach ($nav as $item)
    <a class="nav-link rounded-0 {{ $item['active'] ? 'active bg-primary text-white' : 'text-white-50' }}" href="{{ $item['href'] }}">
      <i class="bi {{ $item['icon'] }} me-2"></i>
      {{ $item['label'] }}
    </a>
  @endforeach
</nav>
