<nav class="portal-tabs" aria-label="Your account">
  @foreach (['portal.dashboard' => 'Dashboard', 'my-bookings' => 'My bookings', 'portal.packages' => 'Packages'] as $route => $label)
    <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
  @endforeach
</nav>
