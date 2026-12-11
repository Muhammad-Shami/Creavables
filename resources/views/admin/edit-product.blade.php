
@extends('layouts.admin')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CATALOGUE</span>
        <h1>Edit Product</h1>
        <p>Update your product details below.</p>
    </div>
</div>

<div class="admin-panel form-panel">

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('admin.update-product', $product->product_id) }}"
          method="POST" enctype="multipart/form-data" class="row g-3">
        @csrf
        @method('PUT')

        <div class="col-md-6">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" class="form-control"
                   value="{{ old('name', $product->name) }}"
                   required maxlength="150">
        </div>

        <div class="col-md-6">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select" required>
                <option value="">Choose category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->category_id }}"
                        {{ old('category_id', $product->category_id) == $category->category_id ? 'selected' : '' }}>
                        {{ $category->category_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label">Price (PKR)</label>
            <input type="number" name="price" class="form-control"
                   value="{{ old('price', $product->price) }}"
                   min="0.01" step="0.01" required>
        </div>

        <div class="col-md-6">
    <label class="form-label">Available Stock Quantity</label>
    <input type="number" name="stock" class="form-control"
           value="{{ old('stock', $product->stock ?? 0) }}" min="0" step="1" required>
    <small class="text-muted">Update the number of units currently available.</small>
</div>
<div class="col-md-6">
    <label class="form-label" for="availability_status">Availability</label>
    <select id="availability_status" name="availability_status" class="form-select" required>
        <option value="available" @selected(old('availability_status', $product->availability_status ?? 'available') === 'available')>Available</option>
        <option value="coming_soon" @selected(old('availability_status', $product->availability_status ?? 'available') === 'coming_soon')>Coming Soon</option>
    </select>
</div>
<div class="col-md-6">
            <label class="form-label">Product Image</label>
            <input type="file" name="image" class="form-control"
                   accept="image/*">

            <small class="text-muted">Leave empty to keep the current image. Maximum 2 MB.</small>

            @if ($product->image)
                <div class="mt-2">
                    <img src="{{ str_starts_with($product->image, 'http') ? $product->image : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                         alt="{{ $product->name }}"
                         width="100"
                         style="border-radius: 8px; object-fit: cover;">
                </div>
            @endif
        </div>

        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"
                      rows="4">{{ old('description', $product->description) }}</textarea>
        </div>

        @include('admin.partials.product-extra-fields')

        <div class="col-12">
            <button type="submit" class="btn btn-primary-custom">
                Update Product
            </button>

            <a href="{{ route('admin.products') }}"
               class="btn btn-outline-secondary ms-2">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
