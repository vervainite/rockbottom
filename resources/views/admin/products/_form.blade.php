@php
    $currentImage = $form['image'] ?? '';
    $atLimit = $activeCount >= (int) config('rockbottom.max_active_products');
    $maxActive = (int) config('rockbottom.max_active_products');
@endphp
<form class="admin-form" method="post" action="{{ $formAction }}" enctype="multipart/form-data" novalidate>
  @csrf
  @if ($isEdit)
    @method('PUT')
  @endif

  @if ($errors->has('form'))
    <div class="rb-alert rb-alert--error" role="alert"><span>{{ $errors->first('form') }}</span></div>
  @endif

  <div class="admin-form-grid">
    <section class="admin-panel">
      <div class="admin-panel__head"><div><p class="eyebrow">The basics</p><h2>Product details</h2></div><span>01</span></div>

      <div class="form-field">
        <label for="name">Product name</label>
        <input id="name" name="name" type="text" maxlength="140" value="{{ old('name', $form['name']) }}" required @if ($errors->has('name')) aria-invalid="true" @endif>
        @if ($errors->has('name'))<p class="field-error">{{ $errors->first('name') }}</p>@endif
      </div>
      <div class="form-row">
        <div class="form-field">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id" required @if ($errors->has('category_id')) aria-invalid="true" @endif>
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
              <option value="{{ (int) $category->id }}" @if ((string) old('category_id', $form['category_id']) === (string) $category->id) selected @endif>{{ $category->name }}</option>
            @endforeach
          </select>
          @if ($errors->has('category_id'))<p class="field-error">{{ $errors->first('category_id') }}</p>@endif
        </div>
        <div class="form-field">
          <label for="price">Price (PHP)</label>
          <input id="price" name="price" type="number" step="0.01" min="0" max="999999.99" value="{{ old('price', $form['price']) }}" required @if ($errors->has('price')) aria-invalid="true" @endif>
          @if ($errors->has('price'))<p class="field-error">{{ $errors->first('price') }}</p>@endif
        </div>
      </div>
      <div class="form-field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="7" maxlength="2000" required @if ($errors->has('description')) aria-invalid="true" @endif>{{ old('description', $form['description']) }}</textarea>
        <p class="field-hint">A small story works better than a spec sheet. 10–2000 characters.</p>
        @if ($errors->has('description'))<p class="field-error">{{ $errors->first('description') }}</p>@endif
      </div>
    </section>

    <div class="admin-stack">
      <section class="admin-panel">
        <div class="admin-panel__head"><div><p class="eyebrow">Artwork</p><h2>Product image</h2></div><span>02</span></div>
        @if ($currentImage)
          <div class="upload-preview">
            <img src="{{ rb_product_image_url($currentImage) }}" alt="Current product image" width="280" height="218">
            <small>Current image</small>
          </div>
        @else
          <div class="upload-preview upload-preview--empty" aria-hidden="true">
            <span>✦</span>
            <small>No image yet</small>
          </div>
        @endif
        <div class="form-field">
          <label for="image">{{ $isEdit ? 'Replace image (optional)' : 'Upload image' }}</label>
          <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" @if (!$isEdit) required @endif @if ($errors->has('image')) aria-invalid="true" @endif>
          <p class="field-hint">JPG, PNG or WebP · at least 300 × 300 px · 5 MB maximum. Images are re-encoded for safety.</p>
          @if ($errors->has('image'))<p class="field-error">{{ $errors->first('image') }}</p>@endif
        </div>
      </section>

      <section class="admin-panel">
        <div class="admin-panel__head"><div><p class="eyebrow">Availability</p><h2>Stock &amp; status</h2></div><span>03</span></div>
        <div class="form-field">
          <label for="stock">Stock on hand</label>
          <input id="stock" name="stock" type="number" min="0" max="9999" value="{{ old('stock', $form['stock']) }}" required @if ($errors->has('stock')) aria-invalid="true" @endif>
          @if ($errors->has('stock'))<p class="field-error">{{ $errors->first('stock') }}</p>@endif
        </div>
        @php
            $formActive = (int) old('active', $form['active']);
        @endphp
        <label class="checkbox-field">
          <input type="checkbox" name="active" value="1" @if ($formActive === 1) checked @endif @if ($atLimit && $formActive !== 1) disabled @endif>
          <span><strong>Show on storefront</strong><small>{{ $atLimit ? 'The ' . $maxActive . ' active slots are full. Archive a product before activating another.' : 'Active products appear in the one unified catalog.' }}</small></span>
        </label>
        @if ($atLimit && $formActive !== 1)
          <input type="hidden" name="active" value="0">
        @endif
        @if ($errors->has('active'))<p class="field-error">{{ $errors->first('active') }}</p>@endif
      </section>
    </div>
  </div>

  <div class="admin-form-actions">
    <a class="text-link" href="{{ route('admin.products') }}">← Cancel</a>
    <button class="btn btn-plum" type="submit">{{ $isEdit ? 'Save changes' : 'Create product' }}</button>
  </div>
</form>
