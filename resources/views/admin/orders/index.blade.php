@extends('layouts.admin')

@section('content')
@php
    $statuses = config('rockbottom.order_statuses');
    $link = static function (array $overrides = []) use ($status, $search): string {
        $query = array_filter([
            'status' => $overrides['status'] ?? ($status !== 'all' ? $status : null),
            'q' => $overrides['q'] ?? ($search !== '' ? $search : null),
            'page' => $overrides['page'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');
        return route('admin.orders.index', $query);
    };
@endphp
<div class="admin-head">
  <div>
    <p class="eyebrow">Fulfilment</p>
    <h1>THE <em>LEDGER.</em></h1>
    <p>{{ number_format($total) }} order{{ $total === 1 ? '' : 's' }} found{{ $pendingCount > 0 ? ' · ' . $pendingCount . ' awaiting action' : '' }}</p>
  </div>
  <form method="get" action="{{ route('admin.orders.index') }}" class="admin-search" role="search">
    @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
    <label class="sr-only" for="order-search">Search orders</label>
    <input type="search" id="order-search" name="q" value="{{ $search }}" placeholder="Order #, name, email, address">
    <button class="btn btn-outline-plum" type="submit">Search</button>
  </form>
</div>

<div class="admin-toolbar">
  <nav class="admin-tabs" aria-label="Filter orders by status">
    <a class="{{ $status === 'all' ? 'is-active' : '' }}" href="{{ $link(['status' => null, 'page' => null]) }}">All <span>{{ $statusCounts['all'] }}</span></a>
    @foreach ($statuses as $s)
      <a class="{{ $status === $s ? 'is-active' : '' }}" href="{{ $link(['status' => $s, 'page' => null]) }}">{{ $s }} <span>{{ $statusCounts[$s] }}</span></a>
    @endforeach
  </nav>
  @if ($search !== '' || $status !== 'all')
    <a class="text-link" href="{{ route('admin.orders.index') }}">Reset filters</a>
  @endif
</div>

<section class="admin-panel">
  @if ($orders->isNotEmpty())
    <div class="table-wrap">
      <table class="admin-table admin-table--orders">
        <thead>
          <tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th class="align-end">Actions</th></tr>
        </thead>
        <tbody>
          @foreach ($orders as $order)
            <tr>
              <td>
                <strong>{{ rb_order_no((int) $order->id) }}</strong>
                <small>{{ rb_date($order->created_at, 'M j, Y · g:i A') }}</small>
              </td>
              <td>
                <strong>{{ $order->customer }}</strong>
                <small>{{ $order->email }}</small>
              </td>
              <td>{{ (int) $order->units }}</td>
              <td>{{ money($order->total) }}</td>
              <td>
                <span class="table-sub">{{ $order->payment_method }}</span>
                <small><span class="status-pill status-pill--{{ match ((string) $order->payment_status) { 'Paid' => 'lime', 'Cancelled' => 'muted', default => 'lavender' } }}">{{ $order->payment_status ?? 'Pending' }}</span></small>
              </td>
              <td><span class="status-pill status-pill--{{ rb_status_tone((string) $order->status) }}">{{ $order->status }}</span></td>
              <td class="align-end"><a class="table-link" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @if ($pages > 1)
      <nav class="admin-pagination" aria-label="Order pages">
        @if ($page > 1)
          <a class="text-link" href="{{ $link(['page' => $page - 1]) }}">← Previous</a>
        @else
          <span class="text-link is-disabled">← Previous</span>
        @endif
        <span>Page {{ $page }} of {{ $pages }}</span>
        @if ($page < $pages)
          <a class="text-link" href="{{ $link(['page' => $page + 1]) }}">Next →</a>
        @else
          <span class="text-link is-disabled">Next →</span>
        @endif
      </nav>
    @endif
  @else
    <div class="admin-empty">
      <p>No orders match this view.</p>
      @if ($search !== '' || $status !== 'all')
        <a class="text-link" href="{{ route('admin.orders.index') }}">Clear filters</a>
      @endif
    </div>
  @endif
</section>
@endsection
