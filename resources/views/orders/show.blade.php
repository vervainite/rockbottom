@extends('layouts.public')

@section('content')
<main id="main" class="section account-section">
  <div class="rb-container account-layout">
    @include('partials.account-nav')
    <div class="account-main">
      <header class="account-head account-head--row">
        <div>
          <p class="eyebrow">Order {{ rb_order_no((int) $order->id) }}</p>
          <h1>YOUR <em>TREASURE.</em></h1>
          <p>Placed {{ rb_date($order->created_at, 'F j, Y') }} · {{ $order->payment_method }}</p>
        </div>
        <span class="status-pill status-pill--{{ rb_status_tone((string) $order->status) }}">{{ $order->status }}</span>
      </header>

      <div class="order-detail-grid">
        <section class="panel">
          <div class="panel__head"><h2>Tracking</h2><span>Live status</span></div>
          @include('partials.order-timeline')
        </section>

        <section class="panel">
          <div class="panel__head"><h2>Delivery</h2><span>COD</span></div>
          <p class="confirmation-address">{!! nl2br(e($order->shipping_address)) !!}</p>
          <p class="confirmation-address">{{ $order->contact_phone }}</p>
          @if (!empty($order->notes))<p class="order-note">“{{ $order->notes }}”</p>@endif
          <p class="payment-pill">{{ $payment->method ?? 'Cash on Delivery' }} · {{ $payment->status ?? 'Pending' }}</p>
        </section>
      </div>

      <section class="panel">
        <div class="panel__head"><h2>Items</h2><span>{{ count($items) }} line{{ count($items) === 1 ? '' : 's' }}</span></div>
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

      <div class="order-detail-actions">
        <a class="text-link" href="{{ route('orders.index') }}">← All orders</a>
        <a class="text-link" href="mailto:hello@rockbottom.ph?subject={{ rawurlencode('Question about ' . rb_order_no((int) $order->id)) }}">Ask about this order ↗</a>
      </div>
    </div>
  </div>
</main>
@endsection
