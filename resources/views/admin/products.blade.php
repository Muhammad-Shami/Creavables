
@extends('layouts.admin')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CATALOGUE</span>
        <h1>Products</h1>
        <p>Manage your shop products here.</p>
    </div>

    <a href="{{ route('admin.add-product') }}" class="btn btn-primary-custom">
        Add Product
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @if ($product->image)
                                <img
                                    src="{{ asset('storage/' . $product->image) }}"
                                    alt="{{ $product->name }}"
                                    width="55"
                                    height="55"
                                    style="object-fit: cover; border-radius: 8px;"
                                >
                            @else
                                <span class="text-muted">No image</span>
                            @endif
                        </td>

                        <td>{{ $product->name }}</td>
                        <td>{{ $product->category_name ?? 'Uncategorized' }}</td>
                        <td>Rs. {{ number_format($product->price, 2) }}</td>

                        <td>
                            
<a href="{{ route('admin.edit-product', $product->product_id) }}" class="text-link">
    Edit
</a>

<form action="{{ route('admin.delete-product', $product->product_id) }}"
      method="POST"
      class="d-inline"
      onsubmit="return confirm('Are you sure you want to delete this product?');">
    @csrf
    @method('DELETE')

    <button type="submit" class="btn btn-sm btn-outline-danger ms-2">
        Delete
    </button>
</form>

                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No products found. Click "Add Product" to add your first product.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
