@extends('layouts.admin')
@section('content')
<div class="admin-heading mb-4">
    <div>
        <span class="eyebrow">ALLERGY & DIET</span>
        <h1>Dietary Tags</h1>
        <p>Create tags such as Eggless, Sugar Free or Nut Free. Assign them to a product from its edit page only after the recipe has been verified.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-panel form-panel">
            <h2 class="mb-3">Add Dietary Tag</h2>
            <form action="{{ route('admin.dietary-tags.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="tag_name">Tag Name <span class="text-danger">*</span></label>
                    <input id="tag_name" name="tag_name" class="form-control @error('tag_name') is-invalid @enderror" value="{{ old('tag_name') }}" maxlength="60" placeholder="e.g. Gluten Free" required>
                    @error('tag_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary-custom w-100"><i class="bi bi-plus-lg me-1"></i> Create Tag</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-panel">
            <h2 class="mb-3">Existing Tags</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light"><tr><th>Tag</th><th>Verified Products</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse($tags as $tag)
                            <tr>
                                <td>
                                    <form action="{{ route('admin.dietary-tags.update', $tag->tag_id) }}" method="POST" class="d-flex gap-2">
                                        @csrf @method('PUT')
                                        <input name="tag_name" class="form-control form-control-sm" value="{{ $tag->tag_name }}" maxlength="60" required aria-label="Tag name">
                                        <button type="submit" class="btn btn-sm btn-outline-custom" title="Save"><i class="bi bi-check-lg"></i></button>
                                    </form>
                                </td>
                                <td>{{ $tag->products_count }}</td>
                                <td class="text-end">
                                    <form action="{{ route('admin.dietary-tags.destroy', $tag->tag_id) }}" method="POST" onsubmit="return confirm('Delete this tag? It will be removed from all products.');" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-4">No dietary tags yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
