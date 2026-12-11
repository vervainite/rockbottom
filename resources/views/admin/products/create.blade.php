@extends('layouts.admin')

@section('content')
<div class="admin-head">
  <div>
    <p class="eyebrow">New find</p>
    <h1>ADD A <em>TREASURE.</em></h1>
    <p>Give it a story, a face, and a place in the collection.</p>
  </div>
  <a class="text-link" href="{{ route('admin.products') }}">← Back to products</a>
</div>
@include('admin.products._form', [
    'formAction' => route('admin.products.store'),
    'isEdit' => false,
])
@endsection
