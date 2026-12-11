@extends('layouts.public')

@section('content')
@php
    $bioText = trim((string) old('bio', $profile->bio ?? ''));
    $bioDisplay = $bioText !== '' ? $bioText : 'Collecting small strange things from the bottom of the pond.';
    $activeStyle = old('card_style', $cardStyle);
    $cardName = old('name', $profile->name);
@endphp
<main id="main" class="section account-section">
  <div class="rb-container account-layout">
    @include('partials.account-nav')
    <div class="account-main" id="settings">
      <header class="account-head account-head--split">
        <div>
          <p class="eyebrow">Your little corner</p>
          <h1>Hello, <em>{{ $profile->name }}.</em></h1>
          <p>Member since {{ $joined }} · {{ $ordersCount }} order{{ $ordersCount === 1 ? '' : 's' }} · {{ money($spent) }} in treasures</p>
        </div>
        <div class="account-head__actions">
          @if (rb_is_owner_admin($profile))
            <a class="btn btn-plum btn-sm" href="{{ route('admin.dashboard') }}">Admin panel ↗</a>
          @endif
          <button class="dock-open" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-controls="mobileNav">
            <span class="dock-open__lines" aria-hidden="true"><i></i><i></i><i></i></span>
            Settings &amp; more
          </button>
        </div>
      </header>

      <section class="collector-stage" aria-labelledby="cardStudioTitle">
        <div class="collector-scene">
          <div
            class="collector-card is-{{ $cardStyle }}"
            data-collector-card
            data-initials="{{ rb_initials((string) $profile->name) }}"
            aria-label="Your collector card. Choose Flip card to see the field notes."
          >
            <div class="collector-card__inner">
              <div class="collector-card__face collector-card__front">
                <div class="collector-cover"{!! $coverUrl ? ' style="background-image:url(' . e($coverUrl) . ')"' : '' !!} data-card-cover>
                  <span class="collector-cover__tag">RockBottom collectors</span>
                  <span class="collector-cover__edition">No. {{ $collectorNo }}</span>
                </div>
                <div class="collector-body">
                  <div class="collector-top">
                    <label class="collector-avatar collector-avatar--edit" for="avatar" data-card-avatar-wrap data-avatar-picker tabindex="0" title="Change profile photo">
                      <img{!! $avatarUrl ? ' src="' . e($avatarUrl) . '"' : '' !!} alt="" width="120" height="120" data-card-avatar{!! $avatarUrl ? '' : ' hidden' !!}>
                      <span data-card-initials{!! $avatarUrl ? ' hidden' : '' !!}>{{ rb_initials((string) $profile->name) }}</span>
                      <span class="collector-avatar__pencil" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l4.2-1L18.8 8.4a2.3 2.3 0 0 0-3.2-3.2L5 15.8 4 20z"/><path d="M13.8 6.4l3.8 3.8"/></svg></span>
                      <span class="sr-only">Change profile photo</span>
                    </label>
                    <span class="collector-rank">{{ $rank }}</span>
                  </div>
                  <h2 class="collector-name" data-card-name>{{ $profile->name }}</h2>
                  <p class="collector-bio" data-card-bio>{{ $bioDisplay }}</p>
                  <div class="collector-specimen">
                    <span class="collector-specimen__label">Found in</span>
                    <span class="collector-specimen__value">Cebu · PH</span>
                  </div>
                  <svg class="collector-doodle" viewBox="0 0 220 46" aria-hidden="true" focusable="false">
                    <path d="M4 36c9-10 18-10 27 0s18 10 27 0 18-10 27 0"/>
                    <path d="M152 26c9-8 22-8 29 0-7 8-20 8-29 0z"/>
                    <path d="M152 26l-8-7v14z"/>
                    <circle class="dot" cx="172" cy="24" r="1.6"/>
                    <circle cx="196" cy="14" r="3.5"/>
                    <circle cx="206" cy="27" r="2"/>
                    <path d="M22 14l2.4 6.4 6.6 2.4-6.6 2.4-2.4 6.4-2.4-6.4-6.6-2.4 6.6-2.4z"/>
                  </svg>
                  <div class="collector-stats">
                    <div><strong>{{ $ordersCount }}</strong><span>orders</span></div>
                    <div><strong>{{ $treasures }}</strong><span>treasures</span></div>
                    <div><strong>{{ $joined }}</strong><span>joined</span></div>
                  </div>
                  <span class="collector-skin-label" data-card-style-label>{{ $styleMeta['label'] }}</span>
                </div>
                <span class="collector-shine" aria-hidden="true"></span>
              </div>
              <div class="collector-card__face collector-card__back">
                <p class="collector-back__kicker">Field notes</p>
                <h3>Found at the bottom.</h3>
                <dl class="collector-back__list">
                  <div><dt>Collector</dt><dd>No. {{ $collectorNo }}</dd></div>
                  <div><dt>Member since</dt><dd>{{ $joined }}</dd></div>
                  <div><dt>Tide rank</dt><dd>{{ $rank }}</dd></div>
                  <div><dt>Treasures</dt><dd>{{ $treasures }}</dd></div>
                  <div><dt>Home reef</dt><dd>Cebu, PH</dd></div>
                </dl>
                <p class="collector-back__quote">“The best things are found below.”</p>
              </div>
            </div>
          </div>
          <div class="collector-controls">
            <button class="btn btn-outline btn-sm" type="button" data-card-flip aria-pressed="false">Flip card</button>
            <p>Tilt with your cursor · <span data-card-style-name>{{ $styleMeta['label'] }}</span></p>
          </div>
        </div>

        <div class="card-studio panel" id="card-studio">
          <div class="panel__head">
            <h2 id="cardStudioTitle">Card studio</h2>
            <span>01</span>
          </div>
          <p class="card-studio__intro">Pick a design, add a face, write a line. The card updates as you type, then save it to keep it.</p>

          @if ($errors->has('form'))<div class="rb-alert rb-alert--error" role="alert"><span>{{ $errors->first('form') }}</span></div>@endif

          <form method="post" action="{{ route('profile.card') }}" class="form-stack card-studio__form" enctype="multipart/form-data" novalidate>
            @csrf

            <fieldset class="card-styles">
              <legend>Card design <span>Twenty-five ways to be found</span></legend>
              @foreach (rb_card_style_groups() as $groupKey => $groupLabel)
                <div class="card-style-group">
                  <p class="card-style-group__title">{{ $groupLabel }}</p>
                  <div class="card-style-grid">
                    @foreach (rb_card_styles() as $key => $meta)
                      @if (($meta['group'] ?? '') !== $groupKey)@continue @endif
                      <label class="card-swatch is-{{ $key }}">
                        <input type="radio" name="card_style" value="{{ $key }}" data-card-style @if ($activeStyle === $key) checked @endif>
                        <span class="card-swatch__mini" aria-hidden="true"><i></i></span>
                        <span class="card-swatch__text">
                          <strong>{{ $meta['label'] }}</strong>
                          <small>{{ $meta['note'] }}</small>
                        </span>
                      </label>
                    @endforeach
                  </div>
                </div>
              @endforeach
              @if ($errors->has('card_style'))<p class="field-error">{{ $errors->first('card_style') }}</p>@endif
            </fieldset>

            <div class="form-field">
              <label for="name">Display name</label>
              <input id="name" name="name" type="text" maxlength="120" value="{{ $cardName }}" required data-card-name-input @if ($errors->has('name')) aria-invalid="true" @endif>
              @if ($errors->has('name'))<p class="field-error">{{ $errors->first('name') }}</p>@endif
            </div>

            <div class="form-field">
              <label for="bio">Card line <span>(optional)</span></label>
              <textarea id="bio" name="bio" rows="2" maxlength="200" data-card-bio-input>{{ old('bio', $profile->bio) }}</textarea>
              <p class="field-hint"><span data-bio-count>{{ mb_strlen((string) old('bio', $profile->bio)) }}</span>/200 · Leave it empty for the house line.</p>
            </div>

            <div class="upload-grid">
              <div class="upload-field">
                <label for="avatar">Profile photo</label>
                <div class="upload-field__row">
                  <span class="upload-thumb" data-avatar-thumb>
                    @if ($avatarUrl)
                      <img src="{{ $avatarUrl }}" alt="" width="64" height="64" data-avatar-thumb-img>
                    @else
                      <span data-avatar-thumb-initials>{{ rb_initials((string) $profile->name) }}</span>
                      <img alt="" width="64" height="64" data-avatar-thumb-img hidden>
                    @endif
                  </span>
                  <div class="upload-field__body">
                    <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" data-avatar-input data-max-bytes="{{ rb_profile_upload_limit() }}" @if ($errors->has('avatar')) aria-invalid="true" @endif>
                    <p class="field-hint">JPG, PNG or WebP · 200 × 200 minimum · up to {{ rb_format_bytes(rb_profile_upload_limit()) }}</p>
                    <p class="field-error" data-upload-error hidden></p>
                    @if ($errors->has('avatar'))<p class="field-error">{{ $errors->first('avatar') }}</p>@endif
                    @if ($avatarUrl)
                      <label class="check-line"><input type="checkbox" name="remove_avatar" value="1" data-avatar-remove> Remove current photo</label>
                    @endif
                  </div>
                </div>
              </div>

              <div class="upload-field">
                <label for="cover">Card cover</label>
                <div class="upload-field__row">
                  <span class="upload-thumb upload-thumb--wide" data-cover-thumb{!! $coverUrl ? ' style="background-image:url(' . e($coverUrl) . ')"' : '' !!}></span>
                  <div class="upload-field__body">
                    <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" data-cover-input data-max-bytes="{{ rb_profile_upload_limit() }}" @if ($errors->has('cover')) aria-invalid="true" @endif>
                    <p class="field-hint">Wide images look best · 200 × 200 minimum · up to {{ rb_format_bytes(rb_profile_upload_limit()) }}</p>
                    <p class="field-error" data-upload-error hidden></p>
                    @if ($errors->has('cover'))<p class="field-error">{{ $errors->first('cover') }}</p>@endif
                    @if ($coverUrl)
                      <label class="check-line"><input type="checkbox" name="remove_cover" value="1" data-cover-remove> Remove current cover</label>
                    @endif
                  </div>
                </div>
              </div>
            </div>

            <button class="btn btn-plum" type="submit">Save card</button>
          </form>

          <dialog class="crop-dialog" data-avatar-crop aria-labelledby="cropTitle">
            <div class="crop-dialog__panel">
              <div class="crop-dialog__head">
                <div>
                  <p class="eyebrow">Profile photo</p>
                  <h2 id="cropTitle">Adjust your photo</h2>
                </div>
                <button class="crop-dialog__close" type="button" data-crop-cancel aria-label="Close photo editor">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
              </div>
              <div class="crop-stage">
                <div class="crop-viewport" data-crop-viewport tabindex="0" aria-label="Photo position. Drag or use the arrow keys to reposition it.">
                  <img alt="" draggable="false" data-crop-image>
                </div>
                <p class="crop-hint">Drag the photo to reposition it, then zoom until it sits right.</p>
                <label class="crop-zoom">
                  <span>Zoom</span>
                  <input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom>
                </label>
              </div>
              <div class="crop-dialog__actions">
                <button class="btn btn-outline btn-sm" type="button" data-crop-cancel>Cancel</button>
                <button class="btn btn-plum btn-sm" type="button" data-crop-apply>Use photo</button>
              </div>
            </div>
          </dialog>
        </div>
      </section>

      <div class="account-cards">
        <section class="panel" id="details">
          <div class="panel__head">
            <h2>Contact &amp; delivery</h2>
            <span>02</span>
          </div>
          <form method="post" action="{{ route('profile.update') }}" class="form-stack" novalidate>
            @csrf
            <div class="form-field">
              <label for="email">Email address</label>
              <input id="email" name="email" type="email" maxlength="190" value="{{ old('email', $profile->email) }}" required @if ($errors->has('email')) aria-invalid="true" @endif>
              @if ($errors->has('email'))<p class="field-error">{{ $errors->first('email') }}</p>@endif
            </div>
            <div class="form-row">
              <div class="form-field">
                <label for="phone">Phone <span>(optional)</span></label>
                <input id="phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $profile->phone) }}" autocomplete="tel" @if ($errors->has('phone')) aria-invalid="true" @endif>
                @if ($errors->has('phone'))<p class="field-error">{{ $errors->first('phone') }}</p>@endif
              </div>
              <div class="form-field form-field--grow">
                <label for="address">Default delivery address <span>(optional)</span></label>
                <input id="address" name="address" type="text" maxlength="500" value="{{ old('address', $profile->address) }}" autocomplete="street-address">
              </div>
            </div>
            <button class="btn btn-outline" type="submit">Save contact details</button>
          </form>
        </section>

        <section class="panel">
          <div class="panel__head">
            <h2>Change password</h2>
            <span>03</span>
          </div>
          <form method="post" action="{{ route('profile.password') }}" class="form-stack" novalidate>
            @csrf
            <div class="form-field">
              <label for="current_password">Current password</label>
              <input id="current_password" name="current_password" type="password" maxlength="200" autocomplete="current-password" required @if ($errors->has('current_password')) aria-invalid="true" @endif>
              @if ($errors->has('current_password'))<p class="field-error">{{ $errors->first('current_password') }}</p>@endif
            </div>
            <div class="form-row">
              <div class="form-field">
                <label for="new_password">New password</label>
                <input id="new_password" name="new_password" type="password" minlength="8" maxlength="200" autocomplete="new-password" required @if ($errors->has('new_password')) aria-invalid="true" @endif>
                @if ($errors->has('new_password'))<p class="field-error">{{ $errors->first('new_password') }}</p>@endif
              </div>
              <div class="form-field">
                <label for="password_confirm">Confirm new password</label>
                <input id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="200" autocomplete="new-password" required @if ($errors->has('password_confirm')) aria-invalid="true" @endif>
                @if ($errors->has('password_confirm'))<p class="field-error">{{ $errors->first('password_confirm') }}</p>@endif
              </div>
            </div>
            <button class="btn btn-outline" type="submit">Update password</button>
          </form>
        </section>
      </div>
    </div>
  </div>
</main>
@endsection
