
@extends('layouts.admin')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CATALOGUE</span>
        <h1>Add Product</h1>
        <p>Add a new dessert to your shop.</p>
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

    <form action="{{ route('admin.store-product') }}"
          method="POST" enctype="multipart/form-data" class="row g-3">
        @csrf

        <div class="col-md-6">
            <label class="form-label">Product Name</label>
            <input type="text" name="name" class="form-control"
                   value="{{ old('name') }}" required maxlength="150">
        </div>

        <div class="col-md-6">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select" required>
                <option value="">Choose category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->category_id }}"
                        {{ old('category_id') == $category->category_id ? 'selected' : '' }}>
                        {{ $category->category_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label">Price (PKR)</label>
            <input type="number" name="price" class="form-control"
                   value="{{ old('price') }}" min="0.01" step="0.01" required>
        </div>

        <div class="col-md-6">
    <label class="form-label">Available Stock Quantity</label>
    <input type="number" name="stock" class="form-control"
           value="{{ old('stock', 0) }}" min="0" step="1" required>
    <small class="text-muted">Enter the number of units currently available.</small>
</div>
<div class="col-md-6">
    <label class="form-label" for="availability_status">Availability</label>
    <select id="availability_status" name="availability_status" class="form-select" required>
        <option value="available" @selected(old('availability_status', 'available') === 'available')>Available</option>
        <option value="coming_soon" @selected(old('availability_status') === 'coming_soon')>Coming Soon</option>
    </select>
</div>
<div class="col-md-6">
            <label class="form-label">Product Image</label>
            <input type="file" name="image" class="form-control"
                   accept="image/*">
            <small class="text-muted">Maximum image size: 2 MB</small>
        </div>

        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control"
                      rows="4">{{ old('description') }}</textarea>
        </div>

        @include('admin.partials.product-extra-fields', ['product' => null])

        <div class="col-12">
            <button type="submit" class="btn btn-primary-custom">
                Save Product
            </button>
            <a href="{{ route('admin.products') }}"
               class="btn btn-outline-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
