@extends('layouts.admin')

@section('content')
<div class="admin-head">
  <div>
    <p class="eyebrow">Editing /{{ $product->slug }}</p>
    <h1>EDIT <em>TREASURE.</em></h1>
    <p>{{ $product->name }} · added {{ rb_date($product->created_at, 'M j, Y') }}</p>
  </div>
  <a class="text-link" href="{{ route('admin.products') }}">← Back to products</a>
</div>
@include('admin.products._form', [
    'formAction' => route('admin.products.update', $product),
    'isEdit' => true,
])
@endsection
