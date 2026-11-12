@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">CATALOGUE MANAGEMENT</span>
        <h1>Products</h1>
        <p>Manage, add, and update desserts displayed on the Craveables shop.</p>
    </div>
    <a href="{{ route('admin.add-product') }}" class="btn btn-primary-custom">
        <i class="bi bi-plus-lg me-1"></i> Add Product
    </a>
</div>

{{-- Filter & Search Toolbar --}}
<div class="admin-panel mb-4 p-3">
    <form action="{{ route('admin.products') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Search product by name or description..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-md-4">
            <select name="category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->category_id }}" {{ request('category_id') == $cat->category_id ? 'selected' : '' }}>
                        {{ $cat->category_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary-custom flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if(request('search') || request('category_id'))
                <a href="{{ route('admin.products') }}" class="btn btn-outline-secondary" title="Clear Filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Products Table --}}
<div class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle table-hover">
            <thead class="table-light">
                <tr>
                    <th style="width: 80px;">Image</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Created</th>
                    <th class="text-end" style="min-width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            @if($product->image)
                                <img src="{{ $product->image }}" alt="{{ $product->name }}" class="rounded-3 object-fit-cover" style="width: 54px; height: 54px;">
                            @else
                                <div class="rounded-3 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 54px; height: 54px;">
                                    <i class="bi bi-cake2"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $product->name }}</strong>
                            @if($product->description)
                                <small class="text-muted d-block text-truncate" style="max-width: 280px;">{{ $product->description }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $product->category->category_name ?? 'Unassigned' }}
                            </span>
                        </td>
                        <td>
                            <strong>Rs. {{ number_format((float)$product->price, 2) }}</strong>
                        </td>
                        <td>
                            @if($product->stock > 10)
                                <span class="badge bg-success-subtle text-success">{{ $product->stock }} in stock</span>
                            @elseif($product->stock > 0)
                                <span class="badge bg-warning-subtle text-warning">{{ $product->stock }} low stock</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Out of stock</span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($product->created_at)->format('d M Y') }}</small>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.edit-product', $product->product_id) }}" class="btn btn-sm btn-outline-custom" title="Edit Product">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form action="{{ route('admin.products.destroy', $product->product_id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete \'{{ addslashes($product->name) }}\'?');" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Product">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                            No products match your criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($products->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
