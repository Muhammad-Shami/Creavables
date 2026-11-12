@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CATALOGUE</span>
        <h1>Add New Product</h1>
        <p>Create a new dessert item and publish it directly to the customer shop.</p>
    </div>
    <a href="{{ route('admin.products') }}" class="btn btn-outline-custom">
        <i class="bi bi-arrow-left me-1"></i> Back to Products
    </a>
</div>

<div class="admin-panel form-panel">
    <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="row g-3 needs-validation" novalidate>
        @csrf
        <div class="col-md-6">
            <label class="form-label" for="prod_name">Product Name <span class="text-danger">*</span></label>
            <input id="prod_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="e.g. Pistachio Milk Cake" required>
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="prod_cat">Category <span class="text-danger">*</span></label>
            <select id="prod_cat" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                <option value="">Choose category</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->category_id }}" {{ old('category_id') == $cat->category_id ? 'selected' : '' }}>
                        {{ $cat->category_name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="prod_price">Price (PKR) <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text">Rs.</span>
                <input id="prod_price" name="price" type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" value="{{ old('price') }}" min="0" placeholder="1500.00" required>
                @error('price')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="prod_stock">Stock / Quantity Available</label>
            <input id="prod_stock" name="stock" type="number" class="form-control @error('stock') is-invalid @enderror" value="{{ old('stock', 50) }}" min="0" placeholder="50">
            @error('stock')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="prod_image">Upload Product Image</label>
            <input id="prod_image" name="image" type="file" class="form-control @error('image') is-invalid @enderror" accept="image/*">
            <small class="text-muted">Supported formats: JPG, PNG, WEBP. Max 3MB.</small>
            @error('image')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label" for="prod_image_url">Or Image URL <small class="text-muted">(Optional)</small></label>
            <input id="prod_image_url" name="image_url" type="url" class="form-control @error('image_url') is-invalid @enderror" value="{{ old('image_url') }}" placeholder="https://images.unsplash.com/...">
            @error('image_url')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12">
            <label class="form-label" for="prod_desc">Product Description</label>
            <textarea id="prod_desc" name="description" class="form-control @error('description') is-invalid @enderror" rows="4" placeholder="Describe the dessert flavours, ingredients, and texture...">{{ old('description') }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom">
                <i class="bi bi-check2-circle me-1"></i> Save Product
            </button>
            <a href="{{ route('admin.products') }}" class="btn btn-outline-secondary">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
