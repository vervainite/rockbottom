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
          <input id="password" name="password" type="password" minlength="8" maxlength="200" autocomplete="new-password" required @if ($errors->has('password')) aria-invalid="true" @endif>
          @if ($errors->has('password'))<p class="field-error">{{ $errors->first('password') }}</p>@else<p class="field-hint">At least 8 characters.</p>@endif
        </div>
        <div class="form-field">
          <label for="password_confirm">Confirm password</label>
          <input id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="200" autocomplete="new-password" required @if ($errors->has('password_confirm')) aria-invalid="true" @endif>
          @if ($errors->has('password_confirm'))<p class="field-error">{{ $errors->first('password_confirm') }}</p>@endif
        </div>
        <button class="btn btn-plum btn-block" type="submit">Create account</button>
      </form>
      <p class="auth-switch">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
  </div>
</main>
@endsection
