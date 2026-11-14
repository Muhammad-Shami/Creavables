@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">STORE ARCHITECTURE</span>
        <h1>Categories</h1>
        <p>Organize desserts into distinct storefront sections and menus.</p>
    </div>
</div>

<div class="row g-4">
    {{-- Left: Add Category Form --}}
    <div class="col-lg-4">
        <div class="admin-panel form-panel">
            <h2 class="mb-3">Add New Category</h2>
            <form action="{{ route('admin.categories.store') }}" method="POST" class="needs-validation" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="new_category_name">Category Name <span class="text-danger">*</span></label>
                    <input id="new_category_name" name="category_name" class="form-control @error('category_name') is-invalid @enderror" value="{{ old('category_name') }}" placeholder="e.g. Tartlets & Pies" required>
                    @error('category_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="btn btn-primary-custom w-100">
                    <i class="bi bi-plus-lg me-1"></i> Create Category
                </button>
            </form>
        </div>
    </div>

    {{-- Right: Categories Table --}}
    <div class="col-lg-8">
        <div class="admin-panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0">Existing Categories</h2>
                <span class="badge bg-light text-dark border">{{ $categories->count() }} Total</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">ID</th>
                            <th>Category Name</th>
                            <th>Products Count</th>
                            <th class="text-end" style="min-width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td><strong>#{{ $category->category_id }}</strong></td>
                                <td>
                                    <strong class="text-dark">{{ $category->category_name }}</strong>
                                </td>
                                <td>
                                    <a href="{{ route('admin.products', ['category_id' => $category->category_id]) }}" class="badge bg-light text-primary border text-decoration-none">
                                        {{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}
                                    </a>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        {{-- Edit Button (triggers modal) --}}
                                        <button type="button" class="btn btn-sm btn-outline-custom" data-bs-toggle="modal" data-bs-target="#editModal{{ $category->category_id }}" title="Edit Category">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        {{-- Delete Button --}}
                                        <form action="{{ route('admin.categories.destroy', $category->category_id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete category \'{{ addslashes($category->category_name) }}\'?');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Category" {{ $category->products_count > 0 ? 'title="Category has products"' : '' }}>
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>

                                    {{-- Edit Category Modal --}}
                                    <div class="modal fade text-start" id="editModal{{ $category->category_id }}" tabindex="-1" aria-labelledby="modalLabel{{ $category->category_id }}" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="{{ route('admin.categories.update', $category->category_id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="modalLabel{{ $category->category_id }}">Edit Category</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                                                        <input name="category_name" class="form-control" value="{{ $category->category_name }}" required>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary-custom btn-sm">Update Name</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No categories defined yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
