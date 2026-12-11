@extends('layouts.admin')

@section('content')
<div class="admin-head">
  <div>
    <p class="eyebrow">Below the surface</p>
    <h1>THE <em>COLLECTORS.</em></h1>
    <p>{{ number_format((int) $summary->total) }} member{{ (int) $summary->total === 1 ? '' : 's' }} · {{ number_format((int) $summary->recent) }} joined in the last 30 days</p>
  </div>
  <form method="get" action="{{ route('admin.customers.index') }}" class="admin-search" role="search">
    <label class="sr-only" for="customer-search">Search customers</label>
    <input type="search" id="customer-search" name="q" value="{{ $search }}" placeholder="Name or email">
    <button class="btn btn-outline-plum" type="submit">Search</button>
  </form>
</div>

<section class="admin-panel">
  @if ($customers->isNotEmpty())
    <div class="table-wrap">
      <table class="admin-table admin-table--customers">
        <thead>
          <tr><th>Customer</th><th>Contact</th><th>Orders</th><th>Spent</th><th>Last order</th><th>Joined</th></tr>
        </thead>
        <tbody>
          @foreach ($customers as $customer)
            <tr>
              <td>
                <div class="table-customer">
                  <span class="avatar-mini">{{ rb_initials($customer->name) }}</span>
                  <div><strong>{{ $customer->name }}</strong><small>#{{ (int) $customer->id }}</small></div>
                </div>
              </td>
              <td>
                <a class="table-sub" href="mailto:{{ $customer->email }}">{{ $customer->email }}</a>
                <small>{{ $customer->phone !== null && $customer->phone !== '' ? $customer->phone : 'No phone saved' }}</small>
              </td>
              <td>{{ (int) $customer->order_count }}</td>
              <td>{{ money($customer->spent) }}</td>
              <td>{{ $customer->last_order ? rb_date($customer->last_order, 'M j, Y') : '—' }}</td>
              <td>{{ rb_date($customer->created_at, 'M j, Y') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @if ($customers->lastPage() > 1)
      <nav class="admin-pagination" aria-label="Customer pages">
        @if ($customers->onFirstPage())
          <span class="text-link is-disabled">← Previous</span>
        @else
          <a class="text-link" href="{{ $customers->previousPageUrl() }}">← Previous</a>
        @endif
        <span>Page {{ $customers->currentPage() }} of {{ $customers->lastPage() }}</span>
        @if ($customers->hasMorePages())
          <a class="text-link" href="{{ $customers->nextPageUrl() }}">Next →</a>
        @else
          <span class="text-link is-disabled">Next →</span>
        @endif
      </nav>
    @endif
  @else
    <div class="admin-empty">
      <p>{{ $search !== '' ? 'No customers match “' . $search . '”.' : 'No customers have registered yet.' }}</p>
      @if ($search !== '')
        <a class="text-link" href="{{ route('admin.customers.index') }}">Clear search</a>
      @endif
    </div>
  @endif
</section>
@endsection
