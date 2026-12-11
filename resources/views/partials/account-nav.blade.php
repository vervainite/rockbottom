@php
    $accountUser = auth()->user();
    $accountAvatar = rb_avatar_url($accountUser);
    $accountBag = rb_cart_count();
    $accountActive = $accountActive ?? '';
@endphp
<aside class="account-side">
  <div class="account-side__user">
    @if ($accountActive === 'profile')
      <label class="avatar avatar--edit{{ $accountAvatar ? ' avatar--photo' : '' }}" for="avatar" data-avatar-picker tabindex="0" title="Change profile photo">
        <img{!! $accountAvatar ? ' src="' . e($accountAvatar) . '"' : '' !!} alt="" width="56" height="56" data-side-avatar-img{!! $accountAvatar ? '' : ' hidden' !!}>
        <span data-side-avatar-initials{!! $accountAvatar ? ' hidden' : '' !!}>{{ rb_initials((string) $accountUser->name) }}</span>
        <span class="avatar__pencil" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l4.2-1L18.8 8.4a2.3 2.3 0 0 0-3.2-3.2L5 15.8 4 20z"/><path d="M13.8 6.4l3.8 3.8"/></svg></span>
        <span class="sr-only">Change profile photo</span>
      </label>
    @else
      <a class="avatar avatar--edit{{ $accountAvatar ? ' avatar--photo' : '' }}" href="{{ route('profile') }}#card-studio" title="Change profile photo">
        <img{!! $accountAvatar ? ' src="' . e($accountAvatar) . '"' : '' !!} alt="" width="56" height="56"{!! $accountAvatar ? '' : ' hidden' !!}>
        <span{!! $accountAvatar ? ' hidden' : '' !!}>{{ rb_initials((string) $accountUser->name) }}</span>
        <span class="avatar__pencil" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l4.2-1L18.8 8.4a2.3 2.3 0 0 0-3.2-3.2L5 15.8 4 20z"/><path d="M13.8 6.4l3.8 3.8"/></svg></span>
      </a>
    @endif
    <div>
      <span>Your little corner</span>
      <strong>{{ $accountUser->name }}</strong>
    </div>
  </div>
  <nav class="account-nav" aria-label="Account">
    <a class="{{ $accountActive === 'profile' ? 'is-active' : '' }}" href="{{ route('profile') }}">Profile <span>01</span></a>
    <a class="{{ $accountActive === 'orders' ? 'is-active' : '' }}" href="{{ route('orders.index') }}">Orders <span>02</span></a>
    <a class="{{ $accountActive === 'cart' ? 'is-active' : '' }}" href="{{ route('cart') }}">Bag <span>{{ $accountBag }}</span></a>
    @if (rb_is_owner_admin($accountUser))
      <a href="{{ route('admin.dashboard') }}">Admin <span>↗</span></a>
    @endif
  </nav>
  <form method="post" action="{{ route('logout') }}" class="account-side__logout">
    @csrf
    <button type="submit" class="link-btn">Sign out</button>
  </form>
</aside>
