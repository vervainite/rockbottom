@extends('layouts.admin')

@section('content')
@php
    $maxActive = (int) config('rockbottom.max_active_products');
    $firstName = explode(' ', (string) auth()->user()->name)[0];
@endphp
<div class="admin-head">
  <div>
    <p class="eyebrow">The view from below</p>
    <h1>{{ $greeting }}, <em>{{ $firstName }}.</em></h1>
    <p>Here is what is happening in the little world today.</p>
  </div>
  <a class="btn btn-plum" href="{{ route('admin.products.create') }}">Add a treasure <span aria-hidden="true">↗</span></a>
</div>

<div class="admin-metrics">
  <article class="admin-metric admin-metric--dark">
    <span class="admin-metric__label">Active products</span>
    <strong>{{ $activeProducts }}<small>/{{ $maxActive }}</small></strong>
    <div class="admin-meter" aria-hidden="true"><span style="width: {{ (int) round($activeProducts / $maxActive * 100) }}%"></span></div>
    <p>{{ $maxActive - $activeProducts }} slot{{ $maxActive - $activeProducts === 1 ? '' : 's' }} remaining</p>
  </article>
  <article class="admin-metric">
    <span class="admin-metric__label">Customers</span>
    <strong>{{ number_format($customerCount) }}</strong>
    <p>Members below the surface</p>
  </article>
  <article class="admin-metric">
    <span class="admin-metric__label">Orders</span>
    <strong>{{ number_format($orderCount) }}</strong>
    <p>{{ $pendingCount }} awaiting processing</p>
  </article>
  <article class="admin-metric admin-metric--lime">
    <span class="admin-metric__label">Treasure earned</span>
    <strong>{{ money($revenue) }}</strong>
    <p>Excluding cancelled orders</p>
  </article>
</div>

<div class="admin-grid">
  <section class="admin-panel admin-panel--wide">
    <div class="admin-panel__head">
      <div><p class="eyebrow">Latest activity</p><h2>Recent orders</h2></div>
      <a class="text-link" href="{{ route('admin.orders.index') }}">All orders ↗</a>
    </div>
    @if ($recentOrders->isNotEmpty())
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
          <tbody>
            @foreach ($recentOrders as $order)
              <tr>
                <td><strong>{{ rb_order_no((int) $order->id) }}</strong><small>{{ rb_date($order->created_at, 'M j, Y') }}</small></td>
                <td>{{ $order->customer }}</td>
                <td>{{ (int) $order->units }}</td>
                <td>{{ money($order->total) }}</td>
                <td><span class="status-pill status-pill--{{ rb_status_tone((string) $order->status) }}">{{ $order->status }}</span></td>
                <td><a class="table-link" href="{{ route('admin.orders.show', $order) }}">Manage</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="admin-empty">No orders yet. The first one will appear here.</p>
    @endif
  </section>

  <div class="admin-stack">
    <section class="admin-panel">
      <div class="admin-panel__head">
        <div><p class="eyebrow">Running low</p><h2>Stock watch</h2></div>
        <a class="text-link" href="{{ route('admin.products') }}">Products ↗</a>
      </div>
      @if ($lowStock->isNotEmpty())
        <ul class="stock-watch">
          @foreach ($lowStock as $product)
            <li>
              <img src="{{ rb_product_image_url($product->image) }}" alt="" width="56" height="44">
              <span>{{ $product->name }}</span>
              <strong class="{{ (int) $product->stock === 0 ? 'is-out' : '' }}">{{ (int) $product->stock === 0 ? 'Sold out' : (int) $product->stock . ' left' }}</strong>
              <a class="table-link" href="{{ route('admin.products.edit', $product) }}">Edit</a>
            </li>
          @endforeach
        </ul>
      @else
        <p class="admin-empty">Every active treasure is comfortably stocked.</p>
      @endif
    </section>

    <section class="admin-panel">
      <div class="admin-panel__head">
        <div><p class="eyebrow">Inbox</p><h2>Messages <span class="count-badge">{{ $unreadMessages }}</span></h2></div>
        <a class="text-link" href="{{ route('admin.messages.index') }}">Open ↗</a>
      </div>
      @if ($newCustomers->isNotEmpty())
        <ul class="new-customers">
          @foreach ($newCustomers as $customer)
            <li>
              <span class="avatar-mini">{{ rb_initials((string) $customer->name) }}</span>
              <div><strong>{{ $customer->name }}</strong><small>{{ $customer->email }}</small></div>
              <time>{{ rb_date($customer->created_at, 'M j') }}</time>
            </li>
          @endforeach
        </ul>
      @else
        <p class="admin-empty">No customers yet.</p>
      @endif
    </section>
  </div>
</div>
@endsection
