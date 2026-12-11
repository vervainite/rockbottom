@php
    $accountUser = auth()->user();
    $accountAvatar = rb_avatar_url($accountUser);
    $accountBag = rb_cart_count();
    $accountActive = $accountActive ?? '';
@endphp
<aside class="account-side">
  <div class="account-side__user">
    <span class="avatar{{ $accountAvatar ? ' avatar--photo' : '' }}">
      @if ($accountAvatar)
        <img src="{{ $accountAvatar }}" alt="" width="56" height="56">
      @else
        {{ rb_initials((string) $accountUser->name) }}
      @endif
    </span>
    <div>
      <span>Your little corner</span>
      <strong>{{ $accountUser->name }}</strong>
    </div>
  </div>
  <nav class="account-nav" aria-label="Account">
    <a class="{{ $accountActive === 'profile' ? 'is-active' : '' }}" href="{{ route('profile') }}">Profile <span>01</span></a>
    <a class="{{ $accountActive === 'orders' ? 'is-active' : '' }}" href="{{ route('orders.index') }}">Orders <span>02</span></a>
    <a class="{{ $accountActive === 'cart' ? 'is-active' : '' }}" href="{{ route('cart') }}">Bag <span>{{ $accountBag }}</span></a>
    @if ($accountUser->isAdmin())
      <a href="{{ route('admin.dashboard') }}">Admin <span>↗</span></a>
    @endif
  </nav>
  <form method="post" action="{{ route('logout') }}" class="account-side__logout">
    @csrf
    <button type="submit" class="link-btn">Sign out</button>
  </form>
</aside>
