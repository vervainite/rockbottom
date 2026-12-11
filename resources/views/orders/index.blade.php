@extends('layouts.public')

@section('content')
<main id="main" class="section account-section">
  <div class="rb-container account-layout">
    @include('partials.account-nav')
    <div class="account-main">
      <header class="account-head">
        <p class="eyebrow">Your treasure trail</p>
        <h1>ORDER <em>HISTORY.</em></h1>
        <p>Every little thing you have found, and where it is now.</p>
      </header>

      @if ($orders->isEmpty())
        <div class="empty-state empty-state--left">
          <span class="empty-state__star" aria-hidden="true">✦</span>
          <h2>No orders yet.</h2>
          <p>Your first treasure is waiting somewhere below.</p>
          <a class="btn btn-plum" href="{{ route('home') }}#shop">Start exploring</a>
        </div>
      @else
        <div class="order-list">
          @foreach ($orders as $order)
            <article class="order-card">
              <div class="order-card__head">
                <div>
                  <p class="mini-label">Order {{ rb_order_no((int) $order->id) }}</p>
                  <p class="order-card__date">{{ rb_date($order->created_at, 'F j, Y') }} · {{ (int) $order->unit_count }} item{{ (int) $order->unit_count === 1 ? '' : 's' }}</p>
                </div>
                <span class="status-pill status-pill--{{ rb_status_tone((string) $order->status) }}">{{ $order->status }}</span>
              </div>
              <div class="order-card__body">
                <div><span>Total</span><strong>{{ money($order->total) }}</strong></div>
                <div><span>Payment</span><strong>{{ $order->payment_method }}</strong></div>
                <div><span>Placed</span><strong>{{ rb_date($order->created_at, 'M j') }}</strong></div>
                <a class="btn btn-outline" href="{{ route('orders.show', $order) }}">Track order <span aria-hidden="true">↗</span></a>
              </div>
            </article>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</main>
@endsection
