@extends('layouts.public')

@section('content')
<main id="main" class="auth-main">
  <div class="rb-container auth-shell">
    <div class="auth-art">
      <img src="{{ rb_asset('assets/images/banners/cowboy-featured.webp') }}" alt="The Cowboy collectible strumming a ukulele beside a glowing lantern in a purple crystal cave" width="1024" height="1536">
      <div class="auth-art__overlay">
        <p class="eyebrow eyebrow--light">Join the underground</p>
        <p class="auth-quote">“Every little treasure<br>deserves a <em>keeper.</em>”</p>
        <span>Series 01 · Found below</span>
      </div>
    </div>
    <div class="auth-panel">
      <p class="eyebrow">A new little corner</p>
      <h1>Create an <em>account.</em></h1>
      <p class="auth-panel__lede">Save your bag, follow your orders, and keep every strange little find in one place.</p>

      <form method="post" action="{{ route('register.store') }}" class="form-stack" novalidate>
        @csrf
        <div class="form-field">
          <label for="name">Your name</label>
          <input id="name" name="name" type="text" maxlength="120" value="{{ old('name') }}" autocomplete="name" required @if ($errors->has('name')) aria-invalid="true" @endif>
          @if ($errors->has('name'))<p class="field-error">{{ $errors->first('name') }}</p>@endif
        </div>
        <div class="form-field">
          <label for="email">Email address</label>
          <input id="email" name="email" type="email" maxlength="190" value="{{ old('email') }}" autocomplete="email" required @if ($errors->has('email')) aria-invalid="true" @endif>
          @if ($errors->has('email'))<p class="field-error">{{ $errors->first('email') }}</p>@endif
        </div>
        <div class="form-field">
          <label for="password">Password</label>
          <div class="password-field">
            <input id="password" name="password" type="password" minlength="8" maxlength="200" autocomplete="new-password" required @if ($errors->has('password')) aria-invalid="true" @endif>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password">
              <svg class="password-toggle__eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="password-toggle__eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            </button>
          </div>
          @if ($errors->has('password'))<p class="field-error">{{ $errors->first('password') }}</p>@else<p class="field-hint">At least 8 characters.</p>@endif
        </div>
        <div class="form-field">
          <label for="password_confirm">Confirm password</label>
          <div class="password-field">
            <input id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="200" autocomplete="new-password" required @if ($errors->has('password_confirm')) aria-invalid="true" @endif>
            <button type="button" class="password-toggle" data-password-toggle aria-controls="password_confirm" aria-pressed="false" aria-label="Show password">
              <svg class="password-toggle__eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="password-toggle__eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            </button>
          </div>
          @if ($errors->has('password_confirm'))<p class="field-error">{{ $errors->first('password_confirm') }}</p>@endif
        </div>
        <button class="btn btn-plum btn-block" type="submit">Create account</button>
      </form>
      <p class="auth-switch">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
  </div>
</main>
@endsection
