@extends('layouts.admin')

@section('content')
@php
    $maxActive = (int) config('rockbottom.max_active_products');
    $activeCount = $activeCount ?? 0;
@endphp
<div class="admin-head">
  <div>
    <p class="eyebrow">Catalog structure</p>
    <h1>THE <em>MAP.</em></h1>
    <p>{{ count($categories) }} categor{{ count($categories) === 1 ? 'y' : 'ies' }} · {{ $activeCount }} of {{ $maxActive }} active treasures</p>
  </div>
  <a class="btn btn-outline-plum" href="{{ route('admin.products') }}">All products <span aria-hidden="true">↗</span></a>
</div>

@if ($errors->has('description'))
  <div class="rb-alert rb-alert--error" role="alert"><span>{{ $errors->first('description') }}</span></div>
@endif

<div class="admin-split">
  <section class="admin-panel">
    <div class="admin-panel__head">
      <div><p class="eyebrow">New shelf</p><h2>Add category</h2></div>
    </div>
    <form method="post" action="{{ route('admin.categories.store') }}" class="admin-form admin-form--compact" novalidate>
      @csrf
      <label class="field">
        <span>Name</span>
        <input type="text" name="name" maxlength="80" required value="{{ old('name') }}" placeholder="e.g. Plush"@if ($errors->has('name')) aria-invalid="true" aria-describedby="cat-name-error" @endif>
        @if ($errors->has('name'))<small class="field-error" id="cat-name-error">{{ $errors->first('name') }}</small>@endif
      </label>
      <label class="field">
        <span>Description <em>optional</em></span>
        <textarea name="description" rows="3" maxlength="255" placeholder="A short line for this shelf.">{{ old('description') }}</textarea>
      </label>
      <button class="btn btn-plum" type="submit">Add category</button>
    </form>
  </section>

  <section class="admin-panel">
    <div class="admin-panel__head">
      <div><p class="eyebrow">Shelf by shelf</p><h2>Categories</h2></div>
      @if ($uncategorised > 0)
        <span class="status-pill status-pill--muted">{{ $uncategorised }} uncategorised</span>
      @endif
    </div>
    @if ($categories->isNotEmpty())
      <ul class="category-list">
        @foreach ($categories as $category)
          <li class="category-row">
            <form method="post" action="{{ route('admin.categories.update', $category) }}" class="category-row__form">
              @csrf
              @method('PUT')
              <div class="category-row__fields">
                <label class="field field--flush">
                  <span class="sr-only">Category name</span>
                  <input type="text" name="name" maxlength="80" required value="{{ $category->name }}">
                </label>
                <label class="field field--flush">
                  <span class="sr-only">Category description</span>
                  <input type="text" name="description" maxlength="255" value="{{ $category->description ?? '' }}" placeholder="Add a description…">
                </label>
              </div>
              <div class="category-row__meta">
                <span><strong>{{ (int) $category->active_count }}</strong> active</span>
                <span><strong>{{ (int) $category->product_count }}</strong> total</span>
              </div>
              <button class="table-link" type="submit">Save</button>
            </form>
            <form method="post" action="{{ route('admin.categories.destroy', $category) }}">
              @csrf
              @method('DELETE')
              <button class="table-link table-link--danger" type="submit"
                data-confirm="Delete “{{ $category->name }}”? Only empty categories can be deleted.">Delete</button>
            </form>
          </li>
        @endforeach
      </ul>
    @else
      <p class="admin-empty">No categories yet. Add the first shelf on the left.</p>
    @endif
  </section>
</div>
@endsection
