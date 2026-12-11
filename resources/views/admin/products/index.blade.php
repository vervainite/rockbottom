@extends('layouts.admin')

@section('content')
@php $maxActive = (int) config('rockbottom.max_active_products'); @endphp
<div class="admin-head">
  <div>
    <p class="eyebrow">Catalog management</p>
    <h1>THE <em>COLLECTION.</em></h1>
    <p>{{ $activeCount }} of {{ $maxActive }} active slots used · {{ $archivedCount }} archived</p>
  </div>
  <a class="btn btn-plum" href="{{ route('admin.products.create') }}">Add product <span aria-hidden="true">↗</span></a>
</div>

@if ($activeCount >= $maxActive)
  <div class="admin-note admin-note--lime">
    <span aria-hidden="true">✦</span>
    <p>The storefront is full at {{ $maxActive }} active products. New products can be saved as archived, or you can archive an existing one first.</p>
  </div>
@endif

<div class="admin-toolbar">
  <nav class="admin-tabs" aria-label="Filter products">
    <a class="{{ $filter === 'all' ? 'is-active' : '' }}" href="{{ route('admin.products') }}">All <span>{{ $totalCount }}</span></a>
    <a class="{{ $filter === 'active' ? 'is-active' : '' }}" href="{{ route('admin.products', ['status' => 'active']) }}">Active <span>{{ $activeCount }}</span></a>
    <a class="{{ $filter === 'archived' ? 'is-active' : '' }}" href="{{ route('admin.products', ['status' => 'archived']) }}">Archived <span>{{ $archivedCount }}</span></a>
  </nav>
  <a class="text-link" href="{{ route('admin.categories') }}">Manage categories ↗</a>
</div>

<section class="admin-panel">
  @if ($rows->isNotEmpty())
    <div class="table-wrap">
      <table class="admin-table admin-table--products">
        <thead>
          <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="align-end">Actions</th></tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <td>
                <div class="table-product">
                  <img src="{{ rb_product_image_url($row->image) }}" alt="" width="72" height="56">
                  <div><strong>{{ $row->name }}</strong><small>/{{ $row->slug }}</small></div>
                </div>
              </td>
              <td>{{ $row->category ?? 'Uncategorised' }}</td>
              <td>{{ money($row->price) }}</td>
              <td><span class="{{ (int) $row->stock === 0 ? 'stock-out' : ((int) $row->stock <= 3 ? 'stock-low' : '') }}">{{ (int) $row->stock }}</span></td>
              <td><span class="status-pill {{ $row->active ? 'status-pill--lime' : 'status-pill--muted' }}">{{ $row->active ? 'Active' : 'Archived' }}</span></td>
              <td class="align-end">
                <div class="table-actions">
                  <a class="table-link" href="{{ route('admin.products.edit', $row) }}">Edit</a>
                  @if ($row->active)
                    <form method="post" action="{{ route('admin.products.archive', $row) }}">
                      @csrf
                      <button class="table-link table-link--danger" type="submit" data-confirm="Archive “{{ $row->name }}”? It will disappear from the storefront.">Archive</button>
                    </form>
                  @else
                    <a class="table-link" href="{{ route('admin.products.edit', $row) }}">Restore</a>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <p class="admin-empty">No products match this filter.</p>
  @endif
</section>
@endsection
