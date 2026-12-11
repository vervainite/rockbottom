@extends('layouts.public')

@section('content')
<main id="main" class="auth-main">
  <div class="rb-container auth-shell">
    <div class="auth-art auth-art--promo">
      <img src="{{ rb_asset('assets/images/hero/promo-art-boys.webp') }}" alt="Night Walker collectible sitting with a lantern in a crystal cave" width="1024" height="1280">
      <div class="auth-art__overlay">
        <p class="eyebrow eyebrow--light">Welcome back</p>
        <p class="auth-quote">“The best things<br>are found <em>below.</em>”</p>
        <span>Est. 2026 · Cebu</span>
      </div>
    </div>
    <div class="auth-panel">
      <p class="eyebrow">Your little corner</p>
      <h1>Sign in to <em>RockBottom.</em></h1>
      <p class="auth-panel__lede">Your bag, your orders, and all the strange little things you left here are waiting.</p>

      @if (session('error'))
        <div class="rb-alert rb-alert--error" role="alert"><span>{{ session('error') }}</span></div>
      @endif

      @if ($error)
        <div class="rb-alert rb-alert--error" role="alert"><span>{{ $error }}</span></div>
      @endif

      <form method="post" action="{{ route('login.store') }}" class="form-stack" novalidate>
        @csrf
        <input type="hidden" name="next" value="{{ $next ?? '' }}">
        <div class="form-field">
          <label for="email">Email address</label>
          <input id="email" name="email" type="email" maxlength="190" value="{{ $email }}" autocomplete="email" required>
        </div>
        <div class="form-field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" maxlength="200" autocomplete="current-password" required>
        </div>
        <button class="btn btn-plum btn-block" type="submit">Sign in</button>
      </form>
      <p class="auth-switch">New to the underground? <a href="{{ route('register') }}">Create an account</a></p>
      <p class="auth-fineprint">Store staff can sign in through the <a href="{{ route('admin.login') }}">admin entrance</a>.</p>
    </div>
  </div>
</main>
@endsection
