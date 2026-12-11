@extends('layouts.admin')

@section('content')
@php
    $nextStatuses = match ((string) $order->status) {
        'Pending'    => ['Processing', 'Cancelled'],
        'Processing' => ['Shipped', 'Cancelled'],
        'Shipped'    => ['Delivered'],
        default      => [],
    };
    $orderNo = rb_order_no((int) $order->id);
    $customer = $order->user;
@endphp
<div class="admin-head">
  <div>
    <p class="eyebrow"><a class="text-link" href="{{ route('admin.orders.index') }}">Orders</a> / {{ $orderNo }}</p>
    <h1>{{ $orderNo }}<span class="admin-head__status status-pill status-pill--{{ rb_status_tone((string) $order->status) }}">{{ $order->status }}</span></h1>
    <p>Placed {{ rb_date($order->created_at, 'F j, Y · g:i A') }} by {{ $customer->name }}</p>
  </div>
  <a class="btn btn-outline-plum" href="{{ route('admin.orders.index') }}">← All orders</a>
</div>

<div class="admin-grid admin-grid--order">
  <div class="admin-stack">
    <section class="admin-panel">
      <div class="admin-panel__head">
        <div><p class="eyebrow">What is inside</p><h2>{{ $units }} treasure{{ $units === 1 ? '' : 's' }}</h2></div>
        <span class="table-sub">{{ count($items) }} line{{ count($items) === 1 ? '' : 's' }}</span>
      </div>
      <ul class="admin-order-items">
        @foreach ($items as $item)
          <li>
            <img src="{{ rb_product_image_url($item->image ?? '') }}" alt="" width="76" height="60">
            <div class="admin-order-items__name">
              <strong>{{ $item->product_name }}</strong>
              <small>{{ (int) $item->quantity }} × {{ money($item->unit_price) }}{{ $item->product_id === null ? ' · product removed' : '' }}</small>
            </div>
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

    <section class="admin-panel">
      <div class="admin-panel__head">
        <div><p class="eyebrow">Journey</p><h2>Status timeline</h2></div>
      </div>
      @include('partials.order-timeline')
    </section>

    @if (!empty($order->notes))
      <section class="admin-panel">
        <div class="admin-panel__head"><div><p class="eyebrow">From the customer</p><h2>Order note</h2></div></div>
        <p class="order-note">“{!! nl2br(e($order->notes)) !!}”</p>
      </section>
    @endif
  </div>

  <div class="admin-stack">
    <section class="admin-panel admin-panel--dark">
      <div class="admin-panel__head">
        <div><p class="eyebrow">Next step</p><h2>Move this order</h2></div>
      </div>
      @if ($nextStatuses)
        <form method="post" action="{{ route('admin.orders.status', $order) }}" class="admin-status-form">
          @csrf
          <div class="admin-status-actions">
            @foreach ($nextStatuses as $next)
              @if ($next === 'Cancelled')
                <button class="btn btn-ghost-light" type="submit" name="status" value="Cancelled"
                  data-confirm="Cancel {{ $orderNo }}? The reserved stock will be returned to the store and the payment marked cancelled.">Cancel order</button>
              @else
                <button class="btn btn-lime" type="submit" name="status" value="{{ $next }}" data-confirm="Mark {{ $orderNo }} as {{ $next }}?">Mark {{ $next }}</button>
              @endif
            @endforeach
          </div>
          <p class="admin-form__hint">
            @if ((string) $order->status === 'Shipped')
              Delivering confirms the cash payment as collected.
            @elseif ((string) $order->status === 'Pending')
              Processing starts packing. Cancelling restocks every item.
            @else
              Shipped orders can only be marked delivered. Cancelled orders are final.
            @endif
          </p>
        </form>
      @else
        <p class="admin-status-final">{{ (string) $order->status === 'Cancelled' ? 'This order was cancelled. Its stock has already been restored.' : 'This order is complete. Nothing left to do.' }}</p>
      @endif
    </section>

    <section class="admin-panel">
      <div class="admin-panel__head"><div><p class="eyebrow">Customer</p><h2>Account</h2></div></div>
      <ul class="admin-kv">
        <li><span>Name</span><strong>{{ $customer->name }}</strong></li>
        <li><span>Email</span><a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a></li>
        <li><span>Account phone</span><strong>{{ $customer->phone ?? '—' }}</strong></li>
        <li><span>Orders</span><a class="text-link" href="{{ route('admin.customers.index', ['q' => $customer->email]) }}">View customer ↗</a></li>
      </ul>
    </section>

    <section class="admin-panel">
      <div class="admin-panel__head"><div><p class="eyebrow">Where it goes</p><h2>Delivery</h2></div></div>
      <p class="admin-address">{!! nl2br(e($order->shipping_address)) !!}</p>
      <p class="admin-address">{{ $order->contact_phone }}</p>
    </section>

    <section class="admin-panel">
      <div class="admin-panel__head"><div><p class="eyebrow">Cash on delivery</p><h2>Payment</h2></div></div>
      <ul class="admin-kv">
        <li><span>Method</span><strong>{{ $payment->method ?? $order->payment_method }}</strong></li>
        <li><span>Amount</span><strong>{{ money($payment->amount ?? $order->total) }}</strong></li>
        <li><span>Status</span><span class="status-pill status-pill--{{ match ((string) ($payment->status ?? 'Pending')) { 'Paid' => 'lime', 'Cancelled' => 'muted', 'Refunded' => 'plum', default => 'lavender' } }}">{{ $payment->status ?? 'Pending' }}</span></li>
        <li><span>Reference</span><strong>{{ $payment->reference ?? '—' }}</strong></li>
      </ul>
    </section>
  </div>
</div>
@endsection
