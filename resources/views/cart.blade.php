@extends('layouts.public')

@section('content')
<main id="main" class="section bag-section">
  <div class="rb-container">
    <header class="page-head">
      <div>
        <p class="eyebrow">Your finds, so far</p>
        <h1>YOUR <em>BAG.</em></h1>
      </div>
      <p class="page-head__meta">{{ $itemCount }} item{{ $itemCount === 1 ? '' : 's' }} · {{ count($items) }} treasure{{ count($items) === 1 ? '' : 's' }}</p>
    </header>

    @if (!$items)
      <div class="empty-state">
        <span class="empty-state__star" aria-hidden="true">✦</span>
        <h2>Nothing down here yet.</h2>
        <p>Your bag is waiting for something strange and lovely.</p>
        <a class="btn btn-plum" href="{{ route('home') }}#shop">Find a treasure <span aria-hidden="true">↗</span></a>
      </div>
    @else
      <div class="bag-layout">
        <div class="bag-items">
          @foreach ($items as $item)
            @php
              $stock = (int) $item['stock'];
              $adjusted = (int) $item['requested_qty'] > (int) $item['qty'];
            @endphp
            <article class="bag-item">
              <a class="bag-item__media" href="{{ route('home') }}#shop" tabindex="-1" aria-hidden="true">
                <img src="{{ rb_product_image_url($item['image']) }}" alt="" width="596" height="464" loading="lazy">
              </a>
              <div class="bag-item__info">
                <p class="mini-label">{{ $item['category'] ?? 'Collectible' }}</p>
                <h2>{{ $item['name'] }}</h2>
                <p class="bag-item__price">{{ money($item['price']) }} each</p>
                @if ($stock < 1)
                  <p class="stock-warning">Sold out — remove to continue.</p>
                @elseif ($adjusted)
                  <p class="stock-warning">Only {{ $stock }} available. Quantity adjusted in your total.</p>
                @endif
                <form method="post" action="{{ route('cart.update') }}" class="bag-item__controls">
                  @csrf
                  <div class="qty-stepper" data-stepper>
                    <button type="button" data-step="-1" aria-label="Decrease quantity of {{ $item['name'] }}">−</button>
                    <label class="sr-only" for="qty-{{ (int) $item['id'] }}">Quantity</label>
                    <input id="qty-{{ (int) $item['id'] }}" name="quantity[{{ (int) $item['id'] }}]" type="number" min="1" max="{{ max(1, min((int) config('rockbottom.max_qty'), $stock)) }}" value="{{ max(1, (int) $item['qty']) }}" inputmode="numeric" @if ($stock < 1) disabled @endif>
                    <button type="button" data-step="1" aria-label="Increase quantity of {{ $item['name'] }}">+</button>
                  </div>
                  <button class="link-btn" type="submit">Update</button>
                </form>
              </div>
              <div class="bag-item__line">
                <span class="bag-item__line-label">Line total</span>
                <strong>{{ money($item['line_total']) }}</strong>
              </div>
              <form method="post" action="{{ route('cart.remove') }}" class="bag-item__remove">
                @csrf
                <input type="hidden" name="product_id" value="{{ (int) $item['id'] }}">
                <button type="submit" class="icon-remove" aria-label="Remove {{ $item['name'] }} from bag" data-confirm="Remove this treasure from your bag?">×</button>
              </form>
            </article>
          @endforeach

          <div class="bag-actions">
            <a class="text-link" href="{{ route('home') }}#shop">← Keep exploring</a>
            <form method="post" action="{{ route('cart.clear') }}">
              @csrf
              <button class="link-btn link-btn--muted" type="submit" data-confirm="Empty your entire bag?">Empty bag</button>
            </form>
          </div>
        </div>

        <aside class="bag-summary">
          <p class="eyebrow">Order summary</p>
          <h2>YOUR <em>TOTAL.</em></h2>
          <dl class="summary-lines">
            <div><dt>Subtotal</dt><dd>{{ money($totals['subtotal']) }}</dd></div>
            <div><dt>Delivery</dt><dd>{{ $totals['shipping'] > 0 ? money($totals['shipping']) : 'Free' }}</dd></div>
          </dl>
          @if ($remaining > 0)
            <div class="shipping-meter">
              <p>Add <strong>{{ money($remaining) }}</strong> more for free delivery.</p>
              <div class="shipping-meter__bar" aria-hidden="true"><span style="width: {{ number_format($progress, 1, '.', '') }}%"></span></div>
            </div>
          @else
            <p class="shipping-free"><span aria-hidden="true">✦</span> Free local delivery unlocked.</p>
          @endif
          <div class="summary-total"><span>Total</span><strong>{{ money($totals['total']) }}</strong></div>
          @auth
            <a class="btn btn-plum btn-block" href="{{ route('checkout') }}">Proceed to checkout <span aria-hidden="true">↗</span></a>
          @else
            <a class="btn btn-plum btn-block" href="{{ route('login', ['next' => route('checkout')]) }}">Sign in to check out</a>
            <p class="bag-summary__note">New here? <a href="{{ route('register') }}">Create an account</a>. Your bag will be saved.</p>
          @endauth
          <ul class="summary-perks">
            <li>Cash on Delivery</li>
            <li>Packed by hand in Cebu</li>
            <li>Secure checkout</li>
          </ul>
        </aside>
      </div>
    @endif
  </div>
</main>
@endsection
