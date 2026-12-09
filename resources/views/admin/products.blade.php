@extends('layouts.admin')

@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CATALOGUE</span>
        <h1>Products</h1>
        <p>Manage, search, and filter your Craveable products.</p>
    </div>

    <a href="{{ route('admin.add-product') }}" class="btn btn-primary-custom">
        <i class="bi bi-plus-lg me-1"></i> Add Product
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="admin-panel mb-4">
    <form action="{{ route('admin.products') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search by product name or description..."
                value="{{ $search }}"
            >
        </div>

        <div class="col-md-4">
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option
                        value="{{ $category->category_id }}"
                        {{ (string) $selectedCategory === (string) $category->category_id ? 'selected' : '' }}
                    >
                        {{ $category->category_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>

            @if($search !== '' || ($selectedCategory !== null && $selectedCategory !== ''))
                <a href="{{ route('admin.products') }}" class="btn btn-outline-secondary">
                    Clear
                </a>
            @endif
        </div>
    </form>
</div>

<div class="admin-panel">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="mb-0">Product Catalogue</h2>
        <span class="text-muted">{{ $products->total() }} product(s) found</span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Created</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @if ($product->image)
                                <img
                                    src="{{ preg_match('/^https?:\/\//i', $product->image) ? $product->image : asset('storage/' . $product->image) }}"
                                    alt="{{ $product->name }}"
                                    width="55"
                                    height="55"
                                    style="object-fit: cover; border-radius: 8px;"
                                >
                            @else
                                <span class="text-muted">No image</span>
                            @endif
                        </td>

                        <td>
                            <strong>{{ $product->name }}</strong>
                            @if($product->description)
                                <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($product->description, 65) }}</small>
                            @endif
                        </td>

                        <td>{{ $product->category_name ?? 'Uncategorized' }}</td>

                        <td>Rs. {{ number_format((float) $product->price, 2) }}</td>

                        <td>
                            @if(($product->availability_status ?? 'available') === 'coming_soon')
                                <span class="badge bg-info-subtle text-info">Coming Soon</span>
                            @endif
                            @if((int) $product->stock > 10)
                                <span class="badge bg-success-subtle text-success">{{ $product->stock }} in stock</span>
                            @elseif((int) $product->stock > 0)
                                <span class="badge bg-warning-subtle text-warning">{{ $product->stock }} low stock</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Out of stock</span>
                            @endif
                        </td>

                        <td>
                            @if($product->created_at)
                                {{ \Illuminate\Support\Carbon::parse($product->created_at)->format('d M Y') }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>

                        <td>
                            <a href="{{ route('admin.edit-product', $product->product_id) }}" class="text-link">
                                Edit
                            </a>

                            <form
                                action="{{ route('admin.delete-product', $product->product_id) }}"
                                method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Are you sure you want to delete this product?');"
                            >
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
                        <td colspan="7" class="text-center text-muted py-4">
                            No products found. Try changing your search or category filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($products->hasPages())
        <div class="mt-3">
            {{ $products->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
