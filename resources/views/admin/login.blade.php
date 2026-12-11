@extends('layouts.plain')

@section('content')
<main id="main" class="admin-login">
  <div class="admin-login__art">
    <img src="{{ rb_asset('assets/images/hero/promo-art-boys.webp') }}" alt="Night Walker collectible sitting with a lantern in a crystal cave" width="1024" height="1280">
    <div class="admin-login__overlay">
      <a class="brand brand--light" href="{{ route('home') }}">
        @include('partials.brand-mark')
        <span class="brand__word">RockBottom</span><span class="brand__dot">.</span>
      </a>
      <div>
        <p class="eyebrow eyebrow--light">The control room</p>
        <p class="auth-quote">“Keep the little<br>things <em>safe.</em>”</p>
        <span>Staff access only · Est. 2026</span>
      </div>
    </div>
  </div>
  <div class="admin-login__panel">
    <div class="admin-login__topline">
      <a class="admin-login__back" href="{{ route('home') }}">← Back to the store</a>
      <button class="theme-link" type="button" data-theme-toggle aria-pressed="false">
        <svg class="theme-toggle__moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13.5A8 8 0 019.4 3.2 8.4 8.4 0 1020 13.5z"/></svg>
        <svg class="theme-toggle__sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.2 5.2l1.4 1.4M17.4 17.4l1.4 1.4M18.8 5.2l-1.4 1.4M6.6 17.4l-1.4 1.4"/></svg>
        <span data-theme-label>Dark mode</span>
      </button>
    </div>
    <p class="eyebrow">RockBottom staff</p>
    <h1>ADMIN <em>SIGN IN.</em></h1>
    <p class="auth-panel__lede">Manage the collection, orders, and the people who collect them.</p>

    @if (session('error'))
      <div class="rb-alert rb-alert--error" role="alert"><span>{{ session('error') }}</span></div>
    @endif

    @if ($error)
      <div class="rb-alert rb-alert--error" role="alert"><span>{{ $error }}</span></div>
    @endif

    <form method="post" action="{{ route('admin.login.store') }}" class="form-stack" novalidate>
      @csrf
      <div class="form-field">
        <label for="email">Staff email</label>
        <input id="email" name="email" type="email" maxlength="190" value="{{ $email }}" autocomplete="username" required>
      </div>
      <div class="form-field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" maxlength="200" autocomplete="current-password" required>
      </div>
      <button class="btn btn-plum btn-block" type="submit">Unlock control room</button>
    </form>
    <p class="auth-fineprint">No default staff password ships with RockBottom. Create the first admin with <code>php artisan rb:create-admin</code>.</p>
  </div>
</main>
@endsection
