@extends('layouts.public')

@section('content')
<main id="main" class="section confirmation-section">
  <div class="rb-container">
    <div class="confirmation-hero">
      <span class="confirmation-mark" aria-hidden="true">✓</span>
      <p class="eyebrow">Order received</p>
      <h1>THANK YOU FOR<br>DIGGING <em>DEEPER.</em></h1>
      <p>Your treasures are reserved. We will pack them by hand — follow every step from your account.</p>
      <div class="confirmation-ref">
        <span>Order</span><strong>{{ rb_order_no((int) $order->id) }}</strong>
        <span>Total</span><strong>{{ money($order->total) }}</strong>
      </div>
    </div>

    <div class="confirmation-layout">
      <section class="panel">
        <div class="panel__head">
          <h2>Your treasures</h2>
          <span>{{ count($items) }} item{{ count($items) === 1 ? '' : 's' }}</span>
        </div>
        <ul class="checkout-items">
          @foreach ($items as $item)
            <li>
              <img src="{{ rb_product_image_url($item->image ?? '') }}" alt="" width="596" height="464" loading="lazy">
              <div><strong>{{ $item->product_name }}</strong><span>{{ (int) $item->quantity }} × {{ money($item->unit_price) }}</span></div>
              <span>{{ money($item->line_total) }}</span>
            </li>
          @endforeach
        </ul>
        <dl class="summary-lines">
          <div><dt>Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
          <div><dt>Delivery</dt><dd>{{ (float) $order->shipping_fee > 0 ? money($order->shipping_fee) : 'Free' }}</dd></div>
          <div class="summary-lines__total"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
        </dl>
      </section>

      <aside class="confirmation-side">
        <section class="panel">
          <div class="panel__head"><h2>Track this order</h2><a class="link-btn" href="{{ route('orders.show', $order) }}">Details ↗</a></div>
          @include('partials.order-timeline')
        </section>
        <section class="panel">
          <div class="panel__head"><h2>Delivery</h2><span>COD</span></div>
          <p class="confirmation-address">{!! nl2br(e($order->shipping_address)) !!}</p>
          <p class="confirmation-address">{{ $order->contact_phone }}</p>
          <p class="payment-pill">{{ $payment->method ?? 'Cash on Delivery' }} · {{ $payment->status ?? 'Pending' }}</p>
        </section>
        <div class="confirmation-actions">
          <a class="btn btn-plum btn-block" href="{{ route('orders.index') }}">View all orders</a>
          <a class="btn btn-outline btn-block" href="{{ route('home') }}#shop">Keep exploring</a>
        </div>
      </aside>
    </div>
  </div>
</main>
@endsection
