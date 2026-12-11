@extends('layouts.public')

@section('content')
<main id="main" class="section checkout-section">
  <div class="rb-container">
    <header class="page-head">
      <div>
        <p class="eyebrow">Almost yours</p>
        <h1>CHECK<em>OUT.</em></h1>
      </div>
      <a class="text-link" href="{{ route('cart') }}">← Back to bag</a>
    </header>

    <ol class="checkout-steps" aria-label="Checkout progress">
      <li class="is-current"><span>01</span> Delivery</li>
      <li><span>02</span> Payment</li>
      <li><span>03</span> Review</li>
    </ol>

    @if (session('checkout_error'))
      <div class="rb-alert rb-alert--error" role="alert"><span>{{ session('checkout_error') }}</span></div>
    @endif

    <div class="checkout-layout">
      <form class="checkout-form" method="post" action="{{ route('checkout.store') }}" novalidate>
        @csrf

        <section class="panel">
          <div class="panel__head">
            <h2>Delivery details</h2>
            <span>01</span>
          </div>
          <div class="checkout-account">
            <div><span>Account</span><strong>{{ $profile->name }}</strong></div>
            <div><span>Email</span><strong>{{ $profile->email }}</strong></div>
            <a class="link-btn" href="{{ route('profile') }}">Edit profile</a>
          </div>
          <div class="form-field">
            <label for="phone">Phone number</label>
            <input id="phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $profile->phone) }}" autocomplete="tel" required @if ($errors->has('phone')) aria-invalid="true" @endif>
            @if ($errors->has('phone'))<p class="field-error">{{ $errors->first('phone') }}</p>@else<p class="field-hint">We only use this to arrange delivery.</p>@endif
          </div>
          <div class="form-field">
            <label for="address">Full delivery address</label>
            <textarea id="address" name="address" rows="3" maxlength="500" autocomplete="street-address" required @if ($errors->has('address')) aria-invalid="true" @endif>{{ old('address', $profile->address) }}</textarea>
            @if ($errors->has('address'))<p class="field-error">{{ $errors->first('address') }}</p>@endif
          </div>
          <div class="form-field">
            <label for="notes">Delivery notes <span>(optional)</span></label>
            <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="Landmarks, gate code, or a little hello.">{{ old('notes') }}</textarea>
          </div>
        </section>

        <section class="panel">
          <div class="panel__head">
            <h2>Payment</h2>
            <span>02</span>
          </div>
          <div class="payment-options">
            <label class="payment-option is-selected">
              <input type="radio" name="payment" value="cod" checked>
              <span class="payment-option__mark" aria-hidden="true"></span>
              <span><strong>Cash on Delivery</strong><small>Pay in cash when your treasures arrive.</small></span>
            </label>
            <label class="payment-option payment-option--disabled">
              <input type="radio" name="payment" value="card" disabled>
              <span class="payment-option__mark" aria-hidden="true"></span>
              <span><strong>Card payment</strong><small>Coming later — not available yet.</small></span>
            </label>
          </div>
          <p class="payment-note">No payment is taken online. Our courier collects the exact total on delivery.</p>
        </section>

        <section class="panel panel--review">
          <div class="panel__head">
            <h2>Review your order</h2>
            <span>03</span>
          </div>
          <ul class="checkout-items">
            @foreach ($totals['rows'] as $item)
              <li>
                <img src="{{ rb_product_image_url($item['image']) }}" alt="" width="596" height="464" loading="lazy">
                <div><strong>{{ $item['name'] }}</strong><span>{{ (int) $item['qty'] }} × {{ money($item['price']) }}</span></div>
                <span>{{ money($item['line_total']) }}</span>
              </li>
            @endforeach
          </ul>
          <p class="checkout-terms">By placing this order you agree to our delivery and returns policy. We will contact you if anything needs confirming.</p>
          <button class="btn btn-plum btn-block btn-lg" type="submit">Place order · {{ money($totals['total']) }}</button>
        </section>
      </form>

      <aside class="checkout-summary">
        <p class="eyebrow">Your summary</p>
        <h2>THE <em>DETAILS.</em></h2>
        <dl class="summary-lines">
          <div><dt>Subtotal</dt><dd>{{ money($totals['subtotal']) }}</dd></div>
          <div><dt>Delivery</dt><dd>{{ $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' }}</dd></div>
          <div><dt>Payment</dt><dd>Cash on Delivery</dd></div>
        </dl>
        <div class="summary-total"><span>Total</span><strong>{{ money($totals['total']) }}</strong></div>
        <p class="checkout-summary__note">Need to change something? <a href="{{ route('cart') }}">Edit your bag</a>.</p>
        <div class="checkout-help">
          <span aria-hidden="true">✦</span>
          <p>Questions about your order?<br><a href="mailto:hello@rockbottom.ph">hello@rockbottom.ph</a></p>
        </div>
      </aside>
    </div>
  </div>
</main>
@endsection
